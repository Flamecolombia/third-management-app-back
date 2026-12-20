<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Catálogo real de proveedores de Flame Colombia:
 * - Tipos de tercero (Proveedor Carbón, Coque, Transporte Nacional, Servicios y Transporte Local).
 * - Formularios diligenciables en la app (hoja de vida, conocimiento de contraparte, política anticorrupción, PEP).
 * - Soportes (documentos que sube el proveedor).
 * - Chequeos (documentos que el tercero lee y acepta: autorización de datos y declaración LA/FT).
 * - Relaciones por tipo de tercero.
 *
 * Es idempotente: si un registro ya existe (por código, nombre o nombre+versión) se reutiliza y no se duplica.
 */
return new class extends Migration
{
    private const VERSION = '01';
    private const SUPPORT_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const SUPPORT_MAX_SIZE_KB = 5120;

    private const THIRD_TYPES = [
        'Proveedor Carbón',
        'Proveedor Coque',
        'Proveedor Transporte Nacional',
        'Proveedor Servicios y Transporte Local',
    ];

    public function up(): void
    {
        $now = now();

        $typeIds = [];
        foreach (self::THIRD_TYPES as $name) {
            $typeIds[$name] = $this->findOrCreate('third_types', ['name' => $name], ['active' => 1], $now);
        }

        $formIds = [];
        foreach ($this->forms() as $index => $form) {
            $formIds[$form['key']] = $this->findOrCreate(
                'forms',
                ['name' => $form['name'], 'version' => self::VERSION],
                [
                    'structure' => json_encode($form['structure'], JSON_UNESCAPED_UNICODE),
                    'order' => $index + 1,
                    'active' => 1,
                ],
                $now
            );
        }

        $supportIds = [];
        foreach ($this->supports() as $key => $support) {
            $supportIds[$key] = $this->supportId($support, $now);
        }

        $checkIds = [];
        foreach ($this->checks() as $key => $check) {
            $checkIds[$key] = $this->checkId($check, $now);
        }

        foreach ($this->typeLinks() as $typeName => $links) {
            $typeId = $typeIds[$typeName];

            foreach ($links['forms'] as $formKey) {
                $this->link('forms_third_types', ['third_type' => $typeId, 'form' => $formIds[$formKey]], $now);
            }
            foreach ($links['supports'] as $supportKey) {
                $this->link('supports_third_types', ['third_type' => $typeId, 'support' => $supportIds[$supportKey]], $now);
            }
            foreach ($links['checks'] as $checkKey) {
                $this->link('third_checks_third_types', ['third_type' => $typeId, 'third_check' => $checkIds[$checkKey]], $now);
            }
        }
    }

    public function down(): void
    {
        $typeIds = DB::table('third_types')->whereIn('name', self::THIRD_TYPES)->pluck('id')->all();

        if (!empty($typeIds)) {
            DB::table('forms_third_types')->whereIn('third_type', $typeIds)->delete();
            DB::table('supports_third_types')->whereIn('third_type', $typeIds)->delete();
            DB::table('third_checks_third_types')->whereIn('third_type', $typeIds)->delete();
        }

        $checkNames = array_column($this->checks(), 'name');
        $checkIds = DB::table('third_checks')->whereIn('name', $checkNames)->pluck('id')->all();
        if (!empty($checkIds)) {
            DB::table('third_checks_third_types')->whereIn('third_check', $checkIds)->delete();
            DB::table('third_checks')->whereIn('id', $checkIds)->delete();
        }

        $formNames = array_column($this->forms(), 'name');
        DB::table('forms')->whereIn('name', $formNames)->where('version', self::VERSION)->delete();

        $supportCodes = array_column($this->supports(), 'code');
        $supportIds = DB::table('supports')->whereIn('code', $supportCodes)->pluck('id')->all();
        if (!empty($supportIds)) {
            DB::table('supports_third_types')->whereIn('support', $supportIds)->delete();
            DB::table('supports')->whereIn('id', $supportIds)->delete();
        }

        DB::table('third_types')->whereIn('name', self::THIRD_TYPES)->delete();
    }

    /* ----------------------------------------------------------------- */
    /* Helpers de persistencia                                            */
    /* ----------------------------------------------------------------- */

    private function findOrCreate(string $table, array $match, array $values, $now): int
    {
        $id = DB::table($table)->where($match)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table($table)->insertGetId(array_merge($match, $values, [
            'created_at' => $now,
            'updated_at' => $now,
        ]));
    }

    private function supportId(array $support, $now): int
    {
        $id = DB::table('supports')
            ->where('code', $support['code'])
            ->orWhere('name', $support['name'])
            ->value('id');

        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('supports')->insertGetId([
            'code' => $support['code'],
            'name' => $support['name'],
            'allowed_extensions' => json_encode(self::SUPPORT_EXTENSIONS),
            'max_size' => self::SUPPORT_MAX_SIZE_KB,
            'has_issue_date' => $support['issueDate'] ? 1 : 0,
            'has_expiration_date' => $support['expirationDate'] ? 1 : 0,
            'template' => '',
            'observation' => null,
            'active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function checkId(array $check, $now): int
    {
        $document = $this->storeCheckDocument($check['file'], $check['storedAs']);

        $id = DB::table('third_checks')
            ->where('name', $check['name'])
            ->where('version', self::VERSION)
            ->value('id');

        if ($id) {
            if ($document) {
                DB::table('third_checks')
                    ->where('id', $id)
                    ->where(function ($query) {
                        $query->whereNull('document')->orWhere('document', '');
                    })
                    ->update(['document' => $document, 'updated_at' => $now]);
            }
            return (int) $id;
        }

        return (int) DB::table('third_checks')->insertGetId([
            'name' => $check['name'],
            'version' => self::VERSION,
            'caption' => $check['caption'],
            'document' => $document ?? '',
            'required' => 1,
            'active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function link(string $table, array $keys, $now): void
    {
        DB::table($table)->insertOrIgnore(array_merge($keys, [
            'created_at' => $now,
            'updated_at' => $now,
        ]));
    }

    /**
     * Copia el PDF del chequeo al disco de archivos externos (mismo lugar donde el sistema sirve los documentos).
     * Si el disco no está configurado en el ambiente, no falla: el chequeo se crea sin documento
     * y el documento se puede cargar después desde la pantalla de chequeos.
     */
    private function storeCheckDocument(string $sourceFile, string $storedAs): ?string
    {
        $disk = config('envvars.external_files_disk_name');
        $source = database_path('documents/providers/'.$sourceFile);

        if (empty($disk) || !is_file($source)) {
            return null;
        }

        $path = 'THIRD_CHECKS_DOCUMENTS/'.$storedAs;
        Storage::disk($disk)->put($path, file_get_contents($source));

        return $path;
    }

    /* ----------------------------------------------------------------- */
    /* Catálogo                                                           */
    /* ----------------------------------------------------------------- */

    /** Qué requiere cada tipo de proveedor, según las listas de documentos de Flame. */
    private function typeLinks(): array
    {
        $formsAll = ['hoja_vida', 'conocimiento_contraparte', 'politica_anticorrupcion'];
        $checksAll = ['autorizacion_datos', 'declaracion_lavado'];

        return [
            'Proveedor Carbón' => [
                'forms' => $formsAll,
                'checks' => $checksAll,
                'supports' => [
                    'rut', 'camara_comercio', 'cedula_rl', 'certificacion_bancaria',
                    'rucom_comercializador', 'rucom_titular', 'registro_minero', 'licencia_ambiental',
                    'carta_autorizacion_titular', 'carta_comercial',
                ],
            ],
            'Proveedor Coque' => [
                'forms' => $formsAll,
                'checks' => $checksAll,
                'supports' => [
                    'rut', 'camara_comercio', 'cedula_rl', 'certificacion_bancaria',
                    'rucom_comercializador', 'rucom_titular', 'registro_minero',
                    'carta_autorizacion_titular', 'carta_comercial', 'carta_rendimiento',
                ],
            ],
            'Proveedor Transporte Nacional' => [
                'forms' => $formsAll,
                'checks' => $checksAll,
                'supports' => [
                    'rut', 'camara_comercio', 'cedula_rl', 'certificacion_bancaria',
                    'resolucion_mintransporte', 'poliza_responsabilidad_transportadores', 'registro_nacional_carga',
                    'poliza_mercancias', 'plan_seguridad_vial', 'politica_sst',
                ],
            ],
            'Proveedor Servicios y Transporte Local' => [
                'forms' => $formsAll,
                'checks' => $checksAll,
                'supports' => ['rut', 'camara_comercio', 'cedula_rl', 'certificacion_bancaria'],
            ],
        ];
    }

    private function checks(): array
    {
        return [
            'autorizacion_datos' => [
                'name' => 'autorizacion_tratamiento_datos',
                'caption' => 'Autorización para el tratamiento de datos personales',
                'file' => 'autorizacion_tratamiento_datos_personales.pdf',
                'storedAs' => 'autorizacion_tratamiento_datos_personales.pdf',
            ],
            'declaracion_lavado' => [
                'name' => 'declaracion_lavado_activos',
                'caption' => 'Declaración de prevención de lavado de activos y financiación del terrorismo (LA/FT)',
                'file' => 'declaracion_prevencion_lavado_activos.pdf',
                'storedAs' => 'declaracion_prevencion_lavado_activos.pdf',
            ],
        ];
    }

    /** Soportes: documentos que sube el proveedor. Las fechas "no mayor a 30 días" se marcan con fecha de expedición. */
    private function supports(): array
    {
        return [
            'rut' => ['code' => 'RUT', 'name' => 'RUT (no mayor a 30 días)', 'issueDate' => true, 'expirationDate' => false],
            'camara_comercio' => ['code' => 'CAMARA_COMERCIO', 'name' => 'Certificado de existencia y representación legal (no mayor a 30 días)', 'issueDate' => true, 'expirationDate' => false],
            'cedula_rl' => ['code' => 'CED_REP_LEGAL', 'name' => 'Cédula del representante legal', 'issueDate' => false, 'expirationDate' => false],
            'certificacion_bancaria' => ['code' => 'CERT_BANCARIA', 'name' => 'Certificación bancaria (no mayor a 30 días)', 'issueDate' => true, 'expirationDate' => false],
            'rucom_comercializador' => ['code' => 'RUCOM_COMERCIAL', 'name' => 'RUCOM vigente - comercializador', 'issueDate' => false, 'expirationDate' => true],
            'rucom_titular' => ['code' => 'RUCOM_TITULAR', 'name' => 'RUCOM vigente - titular minero', 'issueDate' => false, 'expirationDate' => true],
            'registro_minero' => ['code' => 'REG_MINERO', 'name' => 'Certificado de registro minero vigente', 'issueDate' => false, 'expirationDate' => true],
            'licencia_ambiental' => ['code' => 'LIC_AMBIENTAL', 'name' => 'Licencia ambiental', 'issueDate' => false, 'expirationDate' => true],
            'carta_autorizacion_titular' => ['code' => 'CARTA_AUT_TITULAR', 'name' => 'Carta de autorización del titular minero al proveedor (autenticada)', 'issueDate' => false, 'expirationDate' => false],
            'carta_comercial' => ['code' => 'CARTA_COMERCIAL', 'name' => 'Carta comercial para Flame', 'issueDate' => false, 'expirationDate' => false],
            'carta_rendimiento' => ['code' => 'CARTA_RENDIMIENTO', 'name' => 'Carta de rendimiento', 'issueDate' => false, 'expirationDate' => false],
            'resolucion_mintransporte' => ['code' => 'RES_MINTRANSP', 'name' => 'Resolución de operación del Ministerio de Transporte', 'issueDate' => false, 'expirationDate' => false],
            'poliza_responsabilidad_transportadores' => ['code' => 'POLIZA_RC_TRANSP', 'name' => 'Póliza de responsabilidad civil de transportadores vigente', 'issueDate' => false, 'expirationDate' => true],
            'registro_nacional_carga' => ['code' => 'REG_NAL_CARGA', 'name' => 'Registro Nacional de Carga', 'issueDate' => false, 'expirationDate' => false],
            'poliza_mercancias' => ['code' => 'POLIZA_MERC', 'name' => 'Póliza de seguro de mercancías vigente', 'issueDate' => false, 'expirationDate' => true],
            'plan_seguridad_vial' => ['code' => 'PLAN_SEG_VIAL', 'name' => 'Plan estratégico de seguridad vial o certificación del plan', 'issueDate' => false, 'expirationDate' => false],
            'politica_sst' => ['code' => 'POLITICA_SST', 'name' => 'Política de seguridad y salud en el trabajo y medio ambiente', 'issueDate' => false, 'expirationDate' => false],
        ];
    }

    /** Formularios diligenciables en la app. Cada campo usa id único dentro del formulario. */
    private function forms(): array
    {
        return [
            [
                'key' => 'hoja_vida',
                'name' => 'Hoja de vida cliente/proveedor',
                'structure' => $this->hojaVidaStructure(),
            ],
            [
                'key' => 'conocimiento_contraparte',
                'name' => 'Formulario de conocimiento de contraparte (SARLAFT)',
                'structure' => $this->conocimientoContraparteStructure(),
            ],
            [
                'key' => 'politica_anticorrupcion',
                'name' => 'Formato política anticorrupción (PTEE)',
                'structure' => $this->politicaAnticorrupcionStructure(),
            ],
            [
                'key' => 'pep',
                'name' => 'Declaración de persona expuesta políticamente (PEP)',
                'structure' => $this->pepStructure(),
            ],
        ];
    }

    private function hojaVidaStructure(): array
    {
        return [
            $this->section('hv_general', 'Información general', [
                $this->field('hv_nombre_rl', 'text', 'Nombre del representante legal', ['required' => true]),
                $this->field('hv_razon_social', 'text', 'Razón social', ['required' => true]),
                $this->field('hv_direccion', 'text', 'Dirección', ['required' => true]),
                $this->field('hv_ciudad', 'text', 'Ciudad', ['required' => true]),
                $this->field('hv_telefonos', 'text', 'Teléfono(s)', ['required' => true]),
                $this->field('hv_correo', 'text', 'Correo electrónico', ['required' => true]),
                $this->field('hv_web', 'text', 'Página web'),
            ]),
            $this->section('hv_fiscal', 'Información fiscal', [
                $this->field('hv_regimen', 'select', 'Régimen tributario', [
                    'required' => true,
                    'options' => [
                        'Responsable de IVA (anteriormente régimen común)',
                        'No responsable de IVA (anteriormente régimen simplificado)',
                        'Régimen simple de tributación',
                        'Otro',
                    ],
                ]),
                $this->field('hv_regimen_otro', 'text', 'Si es otro, ¿cuál?'),
                $this->field('hv_gran_contribuyente', 'check', 'Gran contribuyente'),
                $this->field('hv_autorretenedor', 'check', 'Autorretenedor'),
                $this->field('hv_resolucion_autorretencion', 'text', 'Número de resolución de autorretención (adjuntar)'),
                $this->field('hv_actividad_ica', 'text', 'Nombre actividad ICA'),
                $this->field('hv_ciiu', 'text', 'Código CIIU', ['required' => true]),
                $this->field('hv_ciudad_ica', 'text', 'Ciudad donde declara impuestos municipales'),
            ]),
            $this->section('hv_actividad', 'Tipo de actividad', [
                $this->field('hv_tipo_actividad', 'checkGroup', 'Tipo de actividad', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Servicios', 'Industrial', 'Comercio'],
                ]),
            ]),
            $this->section('hv_financiera', 'Información financiera y bancaria', [
                $this->field('hv_contacto_contable', 'text', 'Persona de contacto contable', ['required' => true]),
                $this->field('hv_control_lavado', 'radioGroup', '¿Posee control de lavado de activos?', [
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Sí', 'No'],
                ]),
                $this->field('hv_titular_cuenta', 'text', 'Titular de la cuenta', ['required' => true]),
                $this->field('hv_entidad_bancaria', 'text', 'Nombre de la entidad bancaria', ['required' => true]),
                $this->field('hv_tipo_cuenta', 'select', 'Tipo de cuenta bancaria', [
                    'required' => true,
                    'options' => ['Ahorros', 'Corriente'],
                ]),
                $this->field('hv_numero_cuenta', 'text', 'Número de cuenta bancaria', ['required' => true]),
            ]),
            $this->section('hv_mina', 'Información minera (solo proveedores de carbón)', [
                $this->field('hv_municipio_mina', 'text', 'Municipio y nombre de la mina de la cual explotan el carbón', ['colSpan' => 12]),
            ]),
            $this->section('hv_sec_observaciones', 'Observaciones y declaración', [
                $this->field('hv_observaciones', 'textArea', 'Observaciones'),
                $this->field('hv_veracidad', 'check', 'Certifico que la información suministrada es veraz y actualizada', ['colSpan' => 12, 'required' => true]),
            ]),
        ];
    }

    private function conocimientoContraparteStructure(): array
    {
        $personTitles = [
            'Principal o suplente', 'Nombres', 'Apellidos', 'Tipo y nro. de id.',
            'Fecha de expedición', 'Dirección', 'Ciudad', 'Correo electrónico',
        ];

        return [
            $this->section('cc_aviso', 'Aviso de privacidad y declaración', [
                $this->field('cc_aviso_texto', 'longLabel', 'Flame Colombia comunica que los datos personales suministrados en este formulario serán tratados de manera segura y confidencial, conforme a la Ley 1581 de 2012 y sus decretos reglamentarios, con la finalidad de cumplir obligaciones de prevención de riesgos de LA/FT. Consultas o reclamos sobre el tratamiento de sus datos: w.reatiga@llp.legal'),
                $this->field('cc_acepta_aviso', 'check', 'Declaro que los datos suministrados son veraces y que fui informado de las finalidades del tratamiento de mis datos personales', ['colSpan' => 12, 'required' => true]),
            ]),
            $this->section('cc_empresa', 'Información básica de la empresa o persona natural', [
                $this->field('cc_razon_social', 'text', 'Nombre, razón o denominación social', ['colSpan' => 12, 'required' => true]),
                $this->field('cc_tipo_id', 'select', 'Tipo de identificación', [
                    'required' => true,
                    'options' => ['NIT', 'Cédula de ciudadanía', 'Cédula de extranjería', 'Pasaporte', 'Otro'],
                ]),
                $this->field('cc_numero_id', 'text', 'Número de identificación', ['required' => true]),
                $this->field('cc_fecha_expedicion', 'date', 'Fecha de expedición del documento', ['required' => true]),
                $this->field('cc_direccion', 'text', 'Dirección', ['required' => true]),
                $this->field('cc_ciudad', 'text', 'Ciudad', ['required' => true]),
                $this->field('cc_pais', 'text', 'País', ['required' => true]),
                $this->field('cc_tel_fijo', 'text', 'Teléfono fijo'),
                $this->field('cc_tel_celular', 'text', 'Teléfono celular', ['required' => true]),
                $this->field('cc_ciiu', 'text', 'Código CIIU', ['required' => true]),
                $this->field('cc_correo', 'text', 'Correo electrónico', ['required' => true]),
                $this->field('cc_web', 'text', 'Página web'),
                $this->field('cc_tipo_sociedad', 'radioGroup', 'Tipo de sociedad', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Nacional (Colombia)', 'Extranjera', 'Sucursal en Colombia'],
                ]),
                $this->field('cc_pais_extranjera', 'text', 'Si es sociedad extranjera, país'),
                $this->field('cc_matriz', 'textArea', '¿La sociedad es matriz, filial o subsidiaria? Indique nombre/razón social, tipo y número de identificación de las empresas del grupo y la calidad que ostenta', ['colSpan' => 12]),
                $this->field('cc_paises_operacion', 'textArea', '¿En qué países tiene operaciones comerciales y financieras?', ['colSpan' => 12]),
                $this->field('cc_normatividad', 'textArea', '¿Está sujeta a normatividad que la obligue a implementar controles de LA/FT, fraude, corrupción o soborno? ¿Cuál?', ['colSpan' => 12]),
                $this->field('cc_sistema', 'textArea', '¿Qué tipo de sistema de prevención tiene implementado?', ['colSpan' => 12]),
            ]),
            $this->section('cc_representante', 'Representante legal (principal y suplente)', [
                $this->table('cc_tabla_representante', 'Representantes legales', $personTitles, 2, ['Principal', 'Suplente']),
            ]),
            $this->section('cc_oficial', 'Oficial o empleado de cumplimiento (solo personas jurídicas obligadas a SAGRILAFT)', [
                $this->table('cc_tabla_oficial', 'Oficial de cumplimiento', $personTitles, 2, ['Principal', 'Suplente']),
            ]),
            $this->section('cc_junta', 'Junta directiva o consejo de administración (principales y suplentes)', [
                $this->table('cc_tabla_junta', 'Miembros de junta directiva', $personTitles, 10, [
                    'Principal 1', 'Principal 2', 'Principal 3', 'Principal 4', 'Principal 5',
                    'Suplente 1', 'Suplente 2', 'Suplente 3', 'Suplente 4', 'Suplente 5',
                ]),
            ]),
            $this->section('cc_revisor', 'Revisor fiscal o auditor externo', [
                $this->table('cc_tabla_revisor', 'Revisor fiscal', $personTitles, 2, ['Principal', 'Suplente']),
                $this->field('cc_revisor_razon', 'text', 'Si el revisor es una firma: razón social', ['colSpan' => 12]),
                $this->field('cc_revisor_id', 'text', 'Si el revisor es una firma: tipo y número de identificación', ['colSpan' => 12]),
            ]),
            $this->section('cc_socios', 'Accionistas o socios con participación igual o superior al 5%', [
                $this->table('cc_tabla_socios', 'Accionistas o socios', [
                    'Nombres y apellidos / razón social', 'Tipo y nro. de id.', 'Fecha de expedición del documento',
                    'Participación en el capital (%)', 'Dirección', 'Ciudad',
                ], 5),
            ]),
            $this->section('cc_financiera', 'Información financiera (último año en estados financieros)', [
                $this->field('cc_activos', 'number', 'Activos totales'),
                $this->field('cc_pasivos', 'number', 'Pasivos totales'),
                $this->field('cc_patrimonio', 'number', 'Patrimonio'),
                $this->field('cc_ingresos', 'number', 'Ingresos'),
                $this->field('cc_egresos', 'number', 'Egresos'),
                $this->field('cc_otros_ingresos', 'number', 'Otros ingresos'),
            ]),
            $this->section('cc_autorizacion', 'Autorizaciones y firma', [
                $this->field('cc_autoriza_listas', 'check', 'Autorizo a Flame Colombia a consultar las listas públicas de control de LA/FT, centrales de información y bases de datos públicas de la persona jurídica o natural, sus representantes legales, revisores fiscales, junta directiva y socios con participación del 5% o más', ['colSpan' => 12, 'required' => true]),
                $this->field('cc_origen_fondos', 'check', 'Declaro que el origen y procedencia de los recursos son lícitos y que no admitiré fondos provenientes de actividades ilícitas', ['colSpan' => 12, 'required' => true]),
                $this->field('cc_actualizacion', 'check', 'Me comprometo a informar cualquier variación de la información suministrada', ['colSpan' => 12, 'required' => true]),
                $this->field('cc_firmante_nombre', 'text', 'Nombres y apellidos de quien firma', ['required' => true]),
                $this->field('cc_firmante_id', 'text', 'Tipo y número de identificación de quien firma', ['required' => true]),
                $this->field('cc_fecha_firma', 'date', 'Fecha de la firma del documento', ['required' => true]),
            ]),
        ];
    }

    private function politicaAnticorrupcionStructure(): array
    {
        return [
            $this->section('pa_info', 'Información básica', [
                $this->field('pa_razon_social', 'text', 'Razón social', ['required' => true]),
                $this->field('pa_tipo_id', 'select', 'Tipo de identificación', [
                    'required' => true,
                    'options' => ['NIT', 'C.C.', 'C.E.'],
                ]),
                $this->field('pa_numero_id', 'text', 'Número de identificación', ['required' => true]),
            ]),
            $this->section('pa_cumplimiento', '1. Cumplimiento', [
                $this->field('pa_1_1', 'textArea', '1.1 ¿Sus políticas de cumplimiento abarcan todo el grupo o son específicas para la región, el país o la entidad? ¿Cumplen con las leyes anticorrupción aplicables?', ['required' => true]),
                $this->field('pa_1_2', 'textArea', '1.2 ¿Sus políticas y procedimientos cubren regalos y hospitalidad para funcionarios gubernamentales?', ['required' => true]),
                $this->field('pa_1_3', 'textArea', '1.3 ¿Cómo se comunican las políticas y procedimientos anticorrupción a los empleados? ¿Se comunican a socios, terceros o intermediarios? ¿Cómo?', ['required' => true]),
                $this->field('pa_1_4', 'textArea', '1.4 En los últimos cinco años, ¿han surgido aspectos relacionados con posibles violaciones a las leyes anticorrupción (línea telefónica, investigación interna, evaluación de riesgos, denunciantes, etc.)? ¿Cómo se manejaron?', ['required' => true]),
                $this->field('pa_1_5', 'textArea', '1.5 ¿Su organización ha llevado a cabo alguna investigación interna por posibles violaciones a las leyes anticorrupción?', ['required' => true]),
            ]),
            $this->section('pa_intermediarios', '2. Intermediarios', [
                $this->field('pa_2_1', 'textArea', '2.1 ¿Utiliza intermediarios (agentes, consultores, transportistas o distribuidores) para generar ventas con clientes gubernamentales o interactuar con funcionarios en su nombre? Describa la debida diligencia previa, incluida la anticorrupción', ['required' => true]),
                $this->field('pa_2_2', 'radioGroup', '2.2 ¿Las relaciones con los intermediarios están soportadas por contratos?', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Sí', 'No', 'No aplica'],
                ]),
                $this->field('pa_2_3', 'textArea', '2.3 ¿Cómo monitorea a los intermediarios (auditoría periódica, debida diligencia de pagos, comunicación frecuente, etc.) y por quién?', ['required' => true]),
            ]),
            $this->section('pa_pagos', '3. Pagos inadecuados', [
                $this->field('pa_3_1', 'radioGroup', '3.1 ¿Hay razón para creer que sus contratos, permisos o licencias se obtuvieron o mantienen mediante pagos o regalos inadecuados a funcionarios públicos, o que se ocultaron dichos actos?', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Sí', 'No'],
                ]),
                $this->field('pa_3_1_detalle', 'textArea', 'Si respondió Sí, explique'),
            ]),
            $this->section('pa_gobierno', '4. Negocios con el gobierno e interacción', [
                $this->field('pa_4_1', 'textArea', '4.1 ¿Tiene clientes del gobierno (a cualquier nivel)? Si los tiene, ¿cuál es el proceso por el cual se conceden los contratos y qué porción de sus ingresos proviene del gobierno?', ['required' => true]),
                $this->field('pa_4_2', 'textArea', '4.2 ¿Qué agencias gubernamentales regulan sus negocios o tienen contacto significativo o autoridad de aprobación sobre usted?', ['required' => true]),
                $this->field('pa_4_3', 'textArea', '4.3 Describa las licencias, permisos y autorizaciones gubernamentales necesarias en los países en los que desarrolla su actividad', ['required' => true]),
                $this->field('pa_4_4', 'radioGroup', '4.4 ¿Patrocina a funcionarios del gobierno en eventos deportivos u otros eventos de entretenimiento?', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Sí', 'No'],
                ]),
            ]),
            $this->section('pa_investigaciones', '5. Investigaciones del gobierno', [
                $this->field('pa_5_1', 'textArea', '5.1 Describa las investigaciones gubernamentales en curso (civiles, penales o administrativas) de usted o de sus funcionarios, directores, empleados o socios por asuntos de corrupción, su situación y los riesgos potenciales', ['required' => true]),
                $this->field('pa_5_2', 'textArea', '5.2 En los últimos 5 años, ¿ha habido investigaciones gubernamentales relacionadas con corrupción en su negocio o en sus funcionarios, directores, empleados o socios? ¿Qué implicó y cómo se resolvió?', ['required' => true]),
                $this->field('pa_5_3', 'textArea', '5.3 ¿Existen investigaciones gubernamentales inminentes o potenciales por posibles pagos inadecuados? Si es así, descríbalas', ['required' => true]),
            ]),
            $this->section('pa_firma', 'Firma', [
                $this->field('pa_veracidad', 'check', 'Declaro que la información suministrada es veraz', ['colSpan' => 12, 'required' => true]),
                $this->field('pa_firma_nombre', 'text', 'Nombre del representante legal', ['required' => true]),
                $this->field('pa_fecha', 'date', 'Fecha de diligenciamiento', ['required' => true]),
            ]),
        ];
    }

    private function pepStructure(): array
    {
        return [
            $this->section('pep_identificacion', 'Identificación del declarante', [
                $this->field('pep_tipo', 'radioGroup', 'Tipo de PEP', [
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Nacional', 'Extranjero'],
                ]),
                $this->field('pep_nombre', 'text', 'Nombres y apellidos completos', ['colSpan' => 12, 'required' => true]),
                $this->field('pep_tipo_id', 'select', 'Tipo de identificación', [
                    'required' => true,
                    'options' => ['CC', 'CE', 'PAS'],
                ]),
                $this->field('pep_numero_id', 'text', 'Número de identificación', ['required' => true]),
                $this->field('pep_calidad', 'select', 'Obrando en calidad de', [
                    'required' => true,
                    'options' => ['Empleado', 'Cliente', 'Proveedor', 'Accionista', 'Beneficiario final'],
                ]),
                $this->field('pep_nit_compania', 'text', 'NIT de la compañía', ['required' => true]),
                $this->field('pep_razon_compania', 'text', 'Razón social de la compañía', ['colSpan' => 12, 'required' => true]),
            ]),
            $this->section('pep_sec_cargo', '1. Datos de identificación del cargo público', [
                $this->field('pep_cargo', 'text', 'Cargo público del Estado colombiano o extranjero que desempeña o desempeñó', ['colSpan' => 12, 'required' => true]),
                $this->field('pep_entidad', 'text', 'Entidad pública en la que desempeña o desempeñó el cargo', ['colSpan' => 12, 'required' => true]),
                $this->field('pep_meses', 'number', 'Meses en los que desempeñó el cargo en los últimos meses', ['required' => true]),
                $this->field('pep_fecha_vinculacion', 'date', 'Fecha de vinculación', ['required' => true]),
                $this->field('pep_fecha_desvinculacion', 'date', 'Fecha de desvinculación (si aplica)'),
                $this->field('pep_maneja_recursos', 'radioGroup', '¿Maneja o manejó recursos públicos del Estado colombiano o extranjero en los últimos meses?', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Sí', 'No'],
                ]),
                $this->field('pep_recursos_no_estado', 'radioGroup', 'Declaro bajo gravedad de juramento que los recursos aportados NO son del Estado colombiano o del Estado extranjero', [
                    'colSpan' => 12,
                    'required' => true,
                    'alignment' => 'H',
                    'options' => ['Sí', 'No'],
                ]),
            ]),
            $this->section('pep_familiares', '2. Familiares (cónyuge, padres, hermanos, hijos, abuelos, nietos, suegros, cuñados, yernos y nueras, entre otros)', [
                $this->table('pep_tabla_familiares', 'Familiares', [
                    'Nombres y apellidos', 'Tipo de identificación', 'Número', 'Tipo de familiar',
                ], 5),
            ]),
            $this->section('pep_asociados', '3. Asociados cercanos (solo personas jurídicas)', [
                $this->table('pep_tabla_asociados', 'Asociados cercanos', [
                    'Nombres y apellidos', 'Tipo de identificación', 'Número', 'Tipo de asociado cercano',
                ], 3),
            ]),
            $this->section('pep_firma', 'Declaración y firma', [
                $this->field('pep_declaro', 'check', 'Declaro bajo gravedad de juramento que los datos consignados son ciertos y me comprometo a informar cualquier modificación dentro de los 30 días siguientes', ['colSpan' => 12, 'required' => true]),
                $this->field('pep_firma_nombre', 'text', 'Nombre de quien firma', ['required' => true]),
                $this->field('pep_firma_documento', 'text', 'Documento de identificación', ['required' => true]),
                $this->field('pep_fecha_diligenciamiento', 'date', 'Fecha de diligenciamiento', ['required' => true]),
            ]),
        ];
    }

    /* ----------------------------------------------------------------- */
    /* Constructores de la estructura de formularios (formato del generador del front) */
    /* ----------------------------------------------------------------- */

    private function section(string $id, string $label, array $fields): array
    {
        return [
            'id' => $id,
            'type' => 'section',
            'fields' => $fields,
            'properties' => ['label' => $label, 'colSpan' => 12],
        ];
    }

    private function field(string $id, string $type, string $label, array $opts = []): array
    {
        $colSpan = $opts['colSpan'] ?? 6;
        $base = [
            'model' => true,
            'label' => $label,
            'colSpan' => $colSpan,
            'disabled' => false,
            'required' => $opts['required'] ?? false,
        ];

        switch ($type) {
            case 'text':
                return ['id' => $id, 'type' => 'text', 'value' => '', 'properties' => $base];

            case 'number':
                return ['id' => $id, 'type' => 'number', 'value' => null, 'properties' => $base];

            case 'date':
                return ['id' => $id, 'type' => 'date', 'value' => null, 'properties' => array_merge($base, ['formatToSave' => ''])];

            case 'textArea':
                return ['id' => $id, 'type' => 'textArea', 'value' => '', 'properties' => array_merge($base, [
                    'colSpan' => $opts['colSpan'] ?? 12,
                    'visibleLines' => 3,
                    'showCounter' => true,
                ])];

            case 'check':
                return ['id' => $id, 'type' => 'check', 'value' => false, 'properties' => array_merge($base, [
                    'dataType' => 'bool',
                    'trueValue' => true,
                    'falseValue' => false,
                ])];

            case 'select':
                return ['id' => $id, 'type' => 'select', 'value' => null, 'properties' => array_merge($base, [
                    'optionsType' => 'M',
                    'manualOptions' => $this->options($opts['options'] ?? []),
                    'exampleOptions' => [],
                ])];

            case 'radioGroup':
            case 'checkGroup':
                return [
                    'id' => $id,
                    'type' => $type,
                    'value' => $type === 'checkGroup' ? [] : null,
                    'properties' => array_merge($base, [
                        'optionsType' => 'M',
                        'manualOptions' => $this->options($opts['options'] ?? []),
                        'exampleOptions' => [],
                        'alignment' => $opts['alignment'] ?? 'V',
                    ]),
                ];

            case 'longLabel':
                return [
                    'id' => $id,
                    'type' => 'longLabel',
                    'value' => null,
                    'properties' => ['label' => $label, 'colSpan' => 12, 'textSize' => 3, 'disabled' => false],
                ];
        }

        throw new \InvalidArgumentException("Tipo de campo no soportado: {$type}");
    }

    private function options(array $labels): array
    {
        return array_map(fn (string $label) => [
            'id' => $label,
            'label' => $label,
            'value' => $label,
        ], $labels);
    }

    /**
     * Tabla de filas fijas. La primera fila es el encabezado con los nombres de columna
     * (celdas tipo "label", no se guardan); las siguientes son filas de captura (celdas de texto).
     * Si se pasa $rowLabels, la primera columna de cada fila se muestra como etiqueta fija (solo lectura).
     */
    private function table(string $id, string $label, array $titles, int $rows, array $rowLabels = []): array
    {
        $headerColumns = [];
        foreach ($titles as $index => $title) {
            $headerColumns[] = [
                'id' => "{$id}_head_c".($index + 1),
                'type' => 'label',
                'value' => null,
                'properties' => [
                    'label' => $title,
                    'model' => false,
                    'disabled' => true,
                    'colSpan' => 12,
                ],
            ];
        }

        $structure = [['id' => "{$id}_head", 'columns' => $headerColumns]];
        for ($row = 1; $row <= $rows; $row++) {
            $columns = [];
            foreach ($titles as $index => $title) {
                if ($index === 0 && isset($rowLabels[$row - 1])) {
                    $columns[] = [
                        'id' => "{$id}_r{$row}_c1",
                        'type' => 'label',
                        'value' => null,
                        'properties' => [
                            'label' => $rowLabels[$row - 1],
                            'model' => false,
                            'disabled' => true,
                            'colSpan' => 12,
                        ],
                    ];
                    continue;
                }

                $columns[] = [
                    'id' => "{$id}_r{$row}_c".($index + 1),
                    'type' => 'text',
                    'value' => '',
                    'properties' => [
                        'model' => true,
                        'label' => $title,
                        'colSpan' => 12,
                        'disabled' => false,
                        'required' => false,
                    ],
                ];
            }
            $structure[] = ['id' => "{$id}_r{$row}", 'columns' => $columns];
        }

        return [
            'id' => $id,
            'type' => 'table',
            'value' => '',
            'options' => [],
            'properties' => [
                'label' => $label,
                'colSpan' => 12,
                'titles' => [],
                'structure' => $structure,
            ],
        ];
    }
};
