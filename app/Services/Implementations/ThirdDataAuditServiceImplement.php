<?php
namespace App\Services\Implementations; 

use App\Services\Interfaces\ThirdDataAuditServiceInterface;
use App\Traits\SendEmail;
use Symfony\Component\HttpFoundation\Response;
use App\Models\{
    Auditor,
    FormThirdRegistrationValue,
    SupportThirdRegistrationValue,
    ThirdCheck,
    ThirdChecksThirdRegistrationCheked,
    ThirdDataAuditReview,
    ThirdRegistration,
    User
};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ThirdDataAuditServiceImplement implements ThirdDataAuditServiceInterface {
    use SendEmail;

    function list(int $getAllStatus) {
        try {
            $auditor = $this->currentAuditor();
            if (!$auditor && !$this->isRoot()) {
                return $this->error('No tiene un perfil de auditor activo', 'Solicite la asignación de un auditor', Response::HTTP_FORBIDDEN);
            }
            $scope = $auditor ? $this->auditorScope($auditor->id) : null;
            $query = ThirdRegistration::from('third_registrations as tr')
                ->select(
                    'tr.id',
                    'tr.nit',
                    't.name',
                    'tr.status as statusCode',
                    DB::raw('CASE
                        WHEN tr.status = "PA" THEN "PENDIENTE DE AUDITORÍA"
                        WHEN tr.status = "EA" THEN "EN REVISIÓN"
                        WHEN tr.status = "O" THEN "OBSERVADO"
                        WHEN tr.status = "A" THEN "APROBADO"
                        WHEN tr.status = "C" THEN "CANCELADO"
                        WHEN tr.status = "I" THEN "INICIADO"
                        ELSE tr.status
                    END AS status'),
                    DB::raw('DATE_FORMAT(tr.updated_at, "%d/%m/%Y") as date')
                )
                ->join('thirds as t', 'tr.third', 't.id')
                ->when($getAllStatus !== 1, function ($query) {
                    return $query->whereIn('tr.status', ['PA', 'EA', 'O']);
                })
                ->orderBy('tr.updated_at', 'desc');

            if ($scope) {
                $query->where(function ($query) use ($scope) {
                    $query->whereExists(function ($sub) use ($scope) {
                        $sub->select(DB::raw(1))
                            ->from('forms_third_registrations as ftr')
                            ->whereColumn('ftr.third_registration', 'tr.id')
                            ->whereIn('ftr.form', $scope['forms'] ?: [0]);
                    })->orWhereExists(function ($sub) use ($scope) {
                        $sub->select(DB::raw(1))
                            ->from('supports_third_registrations as str')
                            ->whereColumn('str.third_registration', 'tr.id')
                            ->whereIn('str.support', $scope['supports'] ?: [0]);
                    })->orWhereExists(function ($sub) use ($scope) {
                        $sub->select(DB::raw(1))
                            ->from('third_checks_third_registrations as tctr')
                            ->whereColumn('tctr.third_registration', 'tr.id')
                            ->whereIn('tctr.third_check', $scope['thirdChecks'] ?: [0]);
                    });
                });
            }

            $rows = $query->get()->map(function ($row) use ($scope) {
                $row->pendingItems = $this->pendingItemsCount((int) $row->id, $scope, $row->statusCode);
                $row->overallSummary = $this->overallSummary((int) $row->id);
                return $row;
            })->filter(function ($row) use ($getAllStatus) {
                return $getAllStatus === 1 || $row->pendingItems > 0 || in_array($row->statusCode, ['PA', 'EA', 'O']);
            })->values();

            $scopeSummary = $this->scopeSummary($auditor);
            if ($rows->count() > 0) {
                return response()->json([
                    'data' => $rows,
                    'scope' => $scopeSummary,
                ], Response::HTTP_OK);
            }
            return response()->json([
                'message' => [[
                    'text' => 'No hay auditorías para mostrar',
                    'detail' => 'No tiene revisiones pendientes',
                ]],
                'scope' => $scopeSummary,
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $e) {
            return $this->error('Se ha presentado un error al cargar sus auditorías', $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function get(int $id) {
        try {
            $auditor = $this->currentAuditor();
            if (!$auditor && !$this->isRoot()) {
                return $this->error('No tiene un perfil de auditor activo', 'Solicite la asignación de un auditor', Response::HTTP_FORBIDDEN);
            }
            $scope = $auditor && !$this->isRoot() ? $this->auditorScope($auditor->id) : null;
            $registration = ThirdRegistration::from('third_registrations as tr')
                ->select('tr.id', 'tr.nit', 't.name', 'tr.status', 'tr.email')
                ->join('thirds as t', 'tr.third', 't.id')
                ->where('tr.id', $id)
                ->first();
            if (!$registration) {
                return $this->error('El alta de tercero no existe', 'por favor recargue la página', Response::HTTP_NOT_FOUND);
            }

            $forms = DB::table('forms_third_registrations as ftr')
                ->join('forms as f', 'ftr.form', 'f.id')
                ->where('ftr.third_registration', $id)
                ->when($scope, fn($query) => $query->whereIn('f.id', $scope['forms'] ?: [0]))
                ->select('f.id', 'f.name', 'f.structure')
                ->get()
                ->map(function ($form) use ($id) {
                    $value = FormThirdRegistrationValue::where('third_registration', $id)->where('form', $form->id)->first();
                    $structure = $form->structure;
                    if (is_string($structure)) {
                        $structure = json_decode($structure, true);
                    }
                    return $this->itemPayload('form', $form->id, $form->name, $id, [
                        'data' => $value ? json_decode($value->data, true) : (object) [],
                        'structure' => $structure ?: [],
                    ]);
                });

            $supports = DB::table('supports_third_registrations as str')
                ->join('supports as s', 'str.support', 's.id')
                ->leftJoin('supports_third_registrations_values as strv', function ($join) use ($id) {
                    $join->on('strv.support', 's.id')->where('strv.third_registration', $id);
                })
                ->where('str.third_registration', $id)
                ->when($scope, fn($query) => $query->whereIn('s.id', $scope['supports'] ?: [0]))
                ->select('s.id', 's.name', 'strv.file', 'strv.issue_date as issueDate', 'strv.expiration_date as expirationDate')
                ->get()
                ->map(fn($support) => $this->itemPayload('support', $support->id, $support->name, $id, [
                    'file' => $support->file,
                    'issueDate' => $support->issueDate,
                    'expirationDate' => $support->expirationDate,
                ]));

            $checks = DB::table('third_checks_third_registrations as tctr')
                ->join('third_checks as tc', 'tctr.third_check', 'tc.id')
                ->where('tctr.third_registration', $id)
                ->when($scope, fn($query) => $query->whereIn('tc.id', $scope['thirdChecks'] ?: [0]))
                ->select('tc.id', 'tc.name', 'tc.caption', 'tc.document', 'tc.required')
                ->get()
                ->map(function ($check) use ($id) {
                    $accepted = ThirdChecksThirdRegistrationCheked::where('third_registration', $id)
                        ->where('third_check', $check->id)
                        ->exists();
                    return $this->itemPayload('check', $check->id, $check->name, $id, [
                        'caption' => $check->caption,
                        'document' => $check->document,
                        'required' => $check->required,
                        'accepted' => $accepted,
                    ]);
                });

            if ($scope && $forms->count() + $supports->count() + $checks->count() === 0) {
                return $this->error('No tiene ítems para revisar en esta alta', 'Su alcance no cubre este proceso', Response::HTTP_FORBIDDEN);
            }

            return response()->json([
                'data' => [
                    'id' => $registration->id,
                    'nit' => $registration->nit,
                    'name' => $registration->name,
                    'email' => $registration->email,
                    'status' => $registration->status,
                    'forms' => $forms,
                    'supports' => $supports,
                    'thirdChecks' => $checks,
                    'overallSummary' => $this->overallSummary($id),
                ]
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            return $this->error('Se ha presentado un error al consultar la auditoría', $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function review(array $data) {
        try {
            $auditor = $this->currentAuditor();
            if (!$auditor && !$this->isRoot()) {
                return $this->error('No tiene un perfil de auditor activo', 'Solicite la asignación de un auditor', Response::HTTP_FORBIDDEN);
            }
            $registrationId = (int) ($data['thirdRegistration'] ?? 0);
            $itemType = $data['itemType'] ?? '';
            $itemId = (int) ($data['itemId'] ?? 0);
            $decision = $data['decision'] ?? '';
            $observation = trim($data['observation'] ?? '');
            if (!in_array($itemType, ['form', 'support', 'check']) || !in_array($decision, ['A', 'O']) || $registrationId < 1 || $itemId < 1) {
                return $this->error('Datos de revisión inválidos', 'Verifique el ítem y la decisión', Response::HTTP_BAD_REQUEST);
            }
            if ($decision === 'O' && $observation === '') {
                return $this->error('Debe ingresar una observación', 'La observación es obligatoria al observar un ítem', Response::HTTP_BAD_REQUEST);
            }
            $registration = ThirdRegistration::find($registrationId);
            if (!$registration || !in_array($registration->status, ['PA', 'EA', 'O'])) {
                return $this->error('El alta no está disponible para auditoría', 'Solo se revisan altas pendientes u observadas', Response::HTTP_BAD_REQUEST);
            }
            if (!$this->itemBelongsToRegistration($registrationId, $itemType, $itemId)) {
                return $this->error('El ítem no pertenece a esta alta', 'Verifique el proceso', Response::HTTP_BAD_REQUEST);
            }
            if ($auditor && !$this->isRoot() && !$this->itemInScope($auditor->id, $itemType, $itemId)) {
                return $this->error('No puede revisar este ítem', 'El ítem no está en su alcance de auditoría', Response::HTTP_FORBIDDEN);
            }
            $latest = $this->latestReview($registrationId, $itemType, $itemId);
            if ($latest && $latest->decision === 'A' && in_array($registration->status, ['PA', 'EA'])) {
                return $this->error('Este ítem ya fue aprobado', 'No es necesario revisarlo de nuevo', Response::HTTP_BAD_REQUEST);
            }

            $previousStatus = $registration->status;

            DB::beginTransaction();
            ThirdDataAuditReview::create([
                'third_registration' => $registrationId,
                'item_type' => $itemType,
                'item_id' => $itemId,
                'user' => Auth::guard('api')->id(),
                'decision' => $decision,
                'observation' => $observation !== '' ? $observation : null,
            ]);
            $registration->status = $this->resolveRegistrationStatus($registrationId);
            $registration->save();
            DB::commit();

            if ($registration->status !== $previousStatus && in_array($registration->status, ['O', 'A'])) {
                $this->notifyStatusChange($registration, $registration->status, $observation !== '' ? $observation : null);
            }

            return response()->json([
                'message' => [[
                    'text' => $decision === 'A' ? 'Ítem aprobado' : 'Ítem observado',
                    'detail' => ''
                ]],
                'data' => [
                    'status' => $registration->status,
                ]
            ], Response::HTTP_OK);
        } catch (\Throwable $e) {
            DB::rollBack();
            return $this->error('No se pudo guardar la revisión', $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function downloadFile(string $url) {
        try {
            $auditor = $this->currentAuditor();
            if (!$auditor && !$this->isRoot()) {
                return $this->error('No tiene un perfil de auditor activo', 'Solicite la asignación de un auditor', Response::HTTP_FORBIDDEN);
            }
            $value = SupportThirdRegistrationValue::where('file', $url)->first();
            if (!$value) {
                return $this->error('El soporte no existe', 'El archivo solicitado no está asociado a un alta', Response::HTTP_NOT_FOUND);
            }
            if ($auditor && !$this->isRoot() && !$this->itemInScope($auditor->id, 'support', (int) $value->support)) {
                return $this->error('No puede descargar este soporte', 'El soporte no está en su alcance de auditoría', Response::HTTP_FORBIDDEN);
            }
            if (!Storage::disk(config('envvars.external_files_disk_name'))->exists($url)) {
                return $this->error('El soporte no existe', 'El archivo no se encuentra en el almacenamiento', Response::HTTP_NOT_FOUND);
            }
            return Storage::disk(config('envvars.external_files_disk_name'))->response($url);
        } catch (\Throwable $e) {
            return $this->error('No se pudo descargar el soporte', $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    function getCheckDocument(int $id) {
        try {
            $auditor = $this->currentAuditor();
            if (!$auditor && !$this->isRoot()) {
                return $this->error('No tiene un perfil de auditor activo', 'Solicite la asignación de un auditor', Response::HTTP_FORBIDDEN);
            }
            if ($auditor && !$this->isRoot() && !$this->itemInScope($auditor->id, 'check', $id)) {
                return $this->error('No puede ver este chequeo', 'El chequeo no está en su alcance de auditoría', Response::HTTP_FORBIDDEN);
            }
            $check = ThirdCheck::find($id);
            if (!$check || !$check->document) {
                return $this->error('El documento no existe', 'El chequeo no tiene un archivo asociado', Response::HTTP_NOT_FOUND);
            }
            if (!Storage::disk(config('envvars.external_files_disk_name'))->exists($check->document)) {
                return $this->error('El documento no existe', 'El archivo no se encuentra en el almacenamiento', Response::HTTP_NOT_FOUND);
            }
            return Storage::disk(config('envvars.external_files_disk_name'))->response($check->document);
        } catch (\Throwable $e) {
            return $this->error('No se pudo consultar el documento', $e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function currentAuditor() {
        return Auditor::where('user', Auth::guard('api')->id())->where('active', 1)->first();
    }

    private function isRoot(): bool {
        $user = User::find(Auth::guard('api')->id());
        return $user ? $user->hasRole('Root') : false;
    }

    private function auditorScope(int $auditorId): array {
        $auditor = Auditor::find($auditorId);
        return [
            'forms' => $auditor ? $auditor->forms()->pluck('forms.id')->toArray() : [],
            'supports' => $auditor ? $auditor->supports()->pluck('supports.id')->toArray() : [],
            'thirdChecks' => $auditor ? $auditor->thirdChecks()->pluck('third_checks.id')->toArray() : [],
        ];
    }

    private function itemPayload(string $type, int $id, string $name, int $registrationId, array $extra): array {
        $latest = $this->latestReview($registrationId, $type, $id);
        $history = ThirdDataAuditReview::from('third_data_audit_reviews as r')
            ->join('users as u', 'r.user', 'u.id')
            ->where('r.third_registration', $registrationId)
            ->where('r.item_type', $type)
            ->where('r.item_id', $id)
            ->orderBy('r.created_at')
            ->select(
                'r.id',
                'r.decision',
                'r.observation',
                'u.name as user',
                DB::raw('DATE_FORMAT(r.created_at, "%d/%m/%Y %H:%i") as date')
            )
            ->get();
        return array_merge([
            'id' => $id,
            'name' => $name,
            'decision' => $latest->decision ?? null,
            'observation' => $latest->observation ?? null,
            'history' => $history,
        ], $extra);
    }

    private function latestReview(int $registrationId, string $type, int $itemId) {
        return ThirdDataAuditReview::where('third_registration', $registrationId)
            ->where('item_type', $type)
            ->where('item_id', $itemId)
            ->orderByDesc('id')
            ->first();
    }

    private function pendingItemsCount(int $registrationId, ?array $scope, string $status): int {
        $items = [];
        $forms = DB::table('forms_third_registrations')->where('third_registration', $registrationId)->pluck('form');
        $supports = DB::table('supports_third_registrations')->where('third_registration', $registrationId)->pluck('support');
        $checks = DB::table('third_checks_third_registrations')->where('third_registration', $registrationId)->pluck('third_check');
        foreach ($forms as $formId) {
            if (!$scope || in_array($formId, $scope['forms'])) {
                $items[] = ['form', $formId];
            }
        }
        foreach ($supports as $supportId) {
            if (!$scope || in_array($supportId, $scope['supports'])) {
                $items[] = ['support', $supportId];
            }
        }
        foreach ($checks as $checkId) {
            if (!$scope || in_array($checkId, $scope['thirdChecks'])) {
                $items[] = ['check', $checkId];
            }
        }
        $pending = 0;
        foreach ($items as [$type, $itemId]) {
            $latest = $this->latestReview($registrationId, $type, (int) $itemId);
            if (!$latest || (in_array($status, ['PA', 'EA']) && $latest->decision === 'O') || ($status === 'O' && $latest->decision !== 'A')) {
                $pending++;
            }
        }
        return $pending;
    }

    private function itemBelongsToRegistration(int $registrationId, string $type, int $itemId): bool {
        if ($type === 'form') {
            return DB::table('forms_third_registrations')->where('third_registration', $registrationId)->where('form', $itemId)->exists();
        }
        if ($type === 'support') {
            return DB::table('supports_third_registrations')->where('third_registration', $registrationId)->where('support', $itemId)->exists();
        }
        return DB::table('third_checks_third_registrations')->where('third_registration', $registrationId)->where('third_check', $itemId)->exists();
    }

    private function itemInScope(int $auditorId, string $type, int $itemId): bool {
        $scope = $this->auditorScope($auditorId);
        if ($type === 'form') {
            return in_array($itemId, $scope['forms']);
        }
        if ($type === 'support') {
            return in_array($itemId, $scope['supports']);
        }
        return in_array($itemId, $scope['thirdChecks']);
    }

    private function resolveRegistrationStatus(int $registrationId): string {
        $items = [];
        foreach (DB::table('forms_third_registrations')->where('third_registration', $registrationId)->pluck('form') as $formId) {
            $items[] = ['form', $formId];
        }
        foreach (DB::table('supports_third_registrations')->where('third_registration', $registrationId)->pluck('support') as $supportId) {
            $items[] = ['support', $supportId];
        }
        foreach (DB::table('third_checks_third_registrations')->where('third_registration', $registrationId)->pluck('third_check') as $checkId) {
            $items[] = ['check', $checkId];
        }
        $hasObservation = false;
        $hasApproval = false;
        $allApproved = count($items) > 0;
        foreach ($items as [$type, $itemId]) {
            $latest = $this->latestReview($registrationId, $type, (int) $itemId);
            if ($latest && $latest->decision === 'O') {
                $hasObservation = true;
            }
            if ($latest && $latest->decision === 'A') {
                $hasApproval = true;
            }
            if (!$latest || $latest->decision !== 'A') {
                $allApproved = false;
            }
        }
        if ($hasObservation) {
            return 'O';
        }
        if ($allApproved) {
            return 'A';
        }
        // Hay revisiones en curso (al menos un ítem aprobado) pero aún faltan ítems por revisar.
        if ($hasApproval) {
            return 'EA';
        }
        return 'PA';
    }

    private function notifyStatusChange(ThirdRegistration $registration, string $status, ?string $observation = null): void {
        $creatorEmail = $registration->user
            ? User::where('id', $registration->user)->value('email')
            : null;
        $recipients = array_values(array_unique(array_filter([
            $registration->email,
            $creatorEmail,
        ], fn($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))));

        if (count($recipients) === 0) {
            return;
        }

        $thirdName = DB::table('thirds')->where('id', $registration->third)->value('name') ?: '';
        $subject = $status === 'A'
            ? 'Proceso de registro de tercero aprobado'
            : 'Proceso de registro de tercero observado';

        foreach ($recipients as $recipient) {
            $this->sendCustomHtmlEmail(
                recipient: $recipient,
                subject: $subject,
                data: [
                    'status' => $status,
                    'nit' => $registration->nit,
                    'thirdName' => $thirdName,
                    'observation' => $observation,
                ],
                bladeView: 'emails.thirdRegistrationStatus',
            );
        }
    }

    private function overallSummary(int $registrationId): array {
        $items = [];
        foreach (DB::table('forms_third_registrations')->where('third_registration', $registrationId)->pluck('form') as $formId) {
            $items[] = ['form', (int) $formId];
        }
        foreach (DB::table('supports_third_registrations')->where('third_registration', $registrationId)->pluck('support') as $supportId) {
            $items[] = ['support', (int) $supportId];
        }
        foreach (DB::table('third_checks_third_registrations')->where('third_registration', $registrationId)->pluck('third_check') as $checkId) {
            $items[] = ['check', (int) $checkId];
        }
        $approved = 0;
        $observed = 0;
        $pending = 0;
        foreach ($items as [$type, $itemId]) {
            $latest = $this->latestReview($registrationId, $type, $itemId);
            if ($latest && $latest->decision === 'A') {
                $approved += 1;
            } elseif ($latest && $latest->decision === 'O') {
                $observed += 1;
            } else {
                $pending += 1;
            }
        }
        return [
            'total' => count($items),
            'approved' => $approved,
            'observed' => $observed,
            'pending' => $pending,
        ];
    }

    private function scopeSummary(?Auditor $auditor): array {
        if (!$auditor) {
            return [
                'isRoot' => $this->isRoot(),
                'forms' => [],
                'supports' => [],
                'thirdChecks' => [],
            ];
        }
        return [
            'isRoot' => $this->isRoot(),
            'forms' => $auditor->forms()->pluck('forms.name')->values()->toArray(),
            'supports' => $auditor->supports()->pluck('supports.name')->values()->toArray(),
            'thirdChecks' => $auditor->thirdChecks()->pluck('third_checks.name')->values()->toArray(),
        ];
    }

    private function error(string $text, string $detail, int $status) {
        return response()->json([
            'message' => [[
                'text' => $text,
                'detail' => $detail,
            ]]
        ], $status);
    }
}
