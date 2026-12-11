<?php
// Preguntas, opciones validas y lectura del archivo XLSX para la encuesta

function get_survey_schema(): array {
    return [
        'sexo' => [
            'label' => 'Sexo',
            'type' => 'radio',
            'required' => true,
            'options' => ['Hombre', 'Mujer', 'No binario', 'Prefiero no decirlo'],
        ],
        'sabe_bullying' => [
            'label' => '1. ¿Sabes qué es el bullying escolar?',
            'short' => '¿Sabes qué es el bullying escolar?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No'],
        ],
        'escuchado_bullying' => [
            'label' => '2. ¿Has escuchado hablar del bullying en tu escuela?',
            'short' => '¿Has escuchado hablar del bullying en tu escuela?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No'],
        ],
        'es_problema' => [
            'label' => '3. ¿Consideras que el bullying es un problema en tu escuela?',
            'short' => '¿Consideras que el bullying es un problema en tu escuela?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'No estoy seguro/a'],
        ],
        'tipos_bullying' => [
            'label' => '4. ¿Qué tipo de bullying conoces?',
            'short' => '¿Qué tipo de bullying conoces?',
            'hint' => 'Puedes seleccionar varios',
            'type' => 'checkbox',
            'required' => true,
            'options' => [
                'Fisico' => 'Físico',
                'Verbal' => 'Verbal',
                'Psicologico' => 'Psicológico',
                'Ciberbullying' => 'Ciberbullying',
            ],
        ],
        'frecuencia' => [
            'label' => '5. ¿Con qué frecuencia observas situaciones de bullying en tu escuela?',
            'short' => '¿Con qué frecuencia observas situaciones de bullying en tu escuela?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Nunca', 'Rara vez', 'A veces', 'Frecuentemente'],
        ],
        'apodos_bullying' => [
            'label' => '6. ¿Crees que los apodos ofensivos son una forma de bullying?',
            'short' => '¿Crees que los apodos ofensivos son una forma de bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Depende de la situación'],
        ],
        'afecta_rendimiento' => [
            'label' => '7. ¿Consideras que el bullying afecta el rendimiento escolar?',
            'short' => '¿Consideras que el bullying afecta el rendimiento escolar?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Tal vez'],
        ],
        'causa_emocionales' => [
            'label' => '8. ¿Crees que el bullying puede causar problemas emocionales?',
            'short' => '¿Crees que el bullying puede causar problemas emocionales?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Depende de la persona'],
        ],
        'ha_presenciado' => [
            'label' => '9. ¿Alguna vez has presenciado una situación de bullying?',
            'short' => '¿Alguna vez has presenciado una situación de bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Prefiero no responder'],
        ],
        'sabe_que_hacer' => [
            'label' => '10. ¿Sabes qué hacer si presencias bullying?',
            'short' => '¿Sabes qué hacer si presencias bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Más o menos'],
        ],
        'a_quien_acudir' => [
            'label' => '11. ¿A quién acudirías si sufrieras bullying?',
            'short' => '¿A quién acudirías si sufrieras bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Mamá', 'Papá', 'Maestro/a', 'Director/a', 'Amigos', 'Nadie'],
        ],
        'maestros_actuan' => [
            'label' => '12. ¿Crees que los maestros actúan adecuadamente ante el bullying?',
            'short' => '¿Crees que los maestros actúan adecuadamente ante el bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'No sé'],
        ],
        'victimas_apoyo' => [
            'label' => '13. ¿Consideras que las víctimas de bullying reciben suficiente apoyo?',
            'short' => '¿Consideras que las víctimas de bullying reciben suficiente apoyo?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'No sé'],
        ],
        'redes_aumentan' => [
            'label' => '14. ¿Crees que las redes sociales pueden aumentar el bullying?',
            'short' => '¿Crees que las redes sociales pueden aumentar el bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Tal vez'],
        ],
        'visto_ciberbullying' => [
            'label' => '15. ¿Has visto casos de ciberbullying entre estudiantes?',
            'short' => '¿Has visto casos de ciberbullying entre estudiantes?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Prefiero no responder'],
        ],
        'orientacion_psicologica' => [
            'label' => '16. ¿Crees que los estudiantes que hacen bullying deberían recibir orientación psicológica?',
            'short' => '¿Crees que los estudiantes que hacen bullying deberían recibir orientación psicológica?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Tal vez'],
        ],
        'sanciones_ayudan' => [
            'label' => '17. ¿Consideras que las sanciones escolares ayudan a prevenir el bullying?',
            'short' => '¿Consideras que las sanciones escolares ayudan a prevenir el bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No', 'Tal vez'],
        ],
        'mas_campanas' => [
            'label' => '18. ¿Te gustaría que hubiera más campañas contra el bullying en tu escuela?',
            'short' => '¿Te gustaría que hubiera más campañas contra el bullying en tu escuela?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No'],
        ],
        'participaria' => [
            'label' => '19. ¿Participarías en actividades para prevenir el bullying?',
            'short' => '¿Participarías en actividades para prevenir el bullying?',
            'type' => 'radio',
            'required' => true,
            'options' => ['Sí', 'No'],
        ],
    ];
}

// Agrupa respuestas equivalentes del Excel para que no se dupliquen en las graficas
function normalize_survey_answer(string $value): string {
    $trimmed = trim($value);
    if ($trimmed === '') return '';

    $map = [
        'SI' => 'Sí',
        'Si' => 'Sí',
        'si' => 'Sí',
        'No sê' => 'No sé',
        'No se' => 'No sé',
        'Prefiero no respoder' => 'Prefiero no responder',
        'Mas o menos' => 'Más o menos',
        'depende de la persona' => 'Depende de la persona',
    ];

    return $map[$trimmed] ?? $trimmed;
}

// Valida en servidor (Capa 2) las respuestas enviadas desde el formulario
function validate_and_sanitize_survey_post(array $source): array {
    $schema = get_survey_schema();
    $valores = [];

    $nombre = sanitize_text($source['nombre_participante'] ?? '', 100, false);
    if ($nombre !== '' && preg_match('/^[\p{L}\p{N}\s.\-\'´]+$/u', $nombre) !== 1) {
        return ['ok' => false, 'error' => 'El nombre contiene caracteres no permitidos.'];
    }
    $valores['nombre_participante'] = $nombre;

    // Correo electronico opcional validado con filter_var
    $correoCheck = validate_optional_email($source['correo_contacto'] ?? '');
    if (!$correoCheck['ok']) {
        return ['ok' => false, 'error' => $correoCheck['error']];
    }
    $valores['correo_contacto'] = $correoCheck['value'];

    // Edad opcional validada con filter_var dentro de rango escolar/adulto
    $edadRaw = trim((string)($source['edad'] ?? ''));
    if ($edadRaw === '') {
        $valores['edad'] = null;
    } else {
        $edadVal = filter_var($edadRaw, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 10, 'max_range' => 99]
        ]);
        if ($edadVal === false) {
            return ['ok' => false, 'error' => 'La edad debe ser un número entero entre 10 y 99 años.'];
        }
        $valores['edad'] = $edadVal;
    }

    foreach ($schema as $campo => $meta) {
        if ($meta['type'] === 'checkbox') {
            $rawArr = $source[$campo] ?? [];
            if (!is_array($rawArr) || empty($rawArr)) {
                return ['ok' => false, 'error' => 'Por favor, responde todas las preguntas obligatorias.'];
            }
            $allowedKeys = array_keys($meta['options']);
            $limpios = [];
            foreach ($rawArr as $item) {
                $cleanItem = sanitize_text(is_string($item) ? $item : '', 50, false);
                if (in_array($cleanItem, $allowedKeys, true) && !in_array($cleanItem, $limpios, true)) {
                    $limpios[] = $cleanItem;
                }
            }
            if (empty($limpios)) {
                return ['ok' => false, 'error' => 'Se detectó una opción no válida en tipos de bullying.'];
            }
            $valores[$campo] = implode(', ', $limpios);
        } else {
            $val = sanitize_text(is_string($source[$campo] ?? '') ? $source[$campo] : '', 100, false);
            if ($val === '') {
                return ['ok' => false, 'error' => 'Por favor, responde todas las preguntas obligatorias.'];
            }
            if (!in_array($val, $meta['options'], true)) {
                return ['ok' => false, 'error' => 'Una de las respuestas seleccionadas no es válida.'];
            }
            $valores[$campo] = $val;
        }
    }

    $valores['propuesta'] = sanitize_text($source['propuesta'] ?? '', 500, true);

    return ['ok' => true, 'data' => $valores];
}

// Lee Datos.xlsx si existe en el servidor
function read_xlsx_survey(string $baseDir = __DIR__): array {
    $fallbackHeaders = [
        'Marca temporal',
        '¿Sabes qué es el bullying escolar?',
        '¿Has escuchado hablar del bullying en tu escuela?',
        '¿Consideras que el bullying es un problema en tu escuela?',
        '¿Qué tipo de bullying conoces?',
        '¿Con qué frecuencia observas situaciones de bullying en tu escuela?',
        '¿Crees que los apodos ofensivos son una forma de bullying?',
        '¿Consideras que el bullying afecta el rendimiento escolar?',
        '¿Crees que el bullying puede causar problemas emocionales?',
        '¿Alguna vez has presenciado una situación de bullying?',
        '¿Sabes qué hacer si presencias bullying?',
        '¿A quién acudirías si sufrieras bullying?',
        '¿Crees que los maestros actúan adecuadamente ante el bullying?',
        '¿Consideras que las víctimas de bullying reciben suficiente apoyo?',
        '¿Crees que las redes sociales pueden aumentar el bullying?',
        '¿Has visto casos de ciberbullying entre estudiantes?',
        '¿Crees que los estudiantes que hacen bullying deberían recibir orientación psicológica?',
        '¿Consideras que las sanciones escolares ayudan a prevenir el bullying?',
        '¿Te gustaría que hubiera más campañas contra el bullying en tu escuela?',
        '¿Participarías en actividades para prevenir el bullying?',
        '¿Qué propondrías para prevenir el bullying en tu escuela?',
    ];

    $archivo = $baseDir . '/datos.xlsx';
    if (!file_exists($archivo) && file_exists($baseDir . '/Datos.xlsx')) {
        $archivo = $baseDir . '/Datos.xlsx';
    }
    if (!file_exists($archivo) || !class_exists('ZipArchive')) {
        return ['headers' => $fallbackHeaders, 'rows' => []];
    }

    $zip = new ZipArchive();
    if ($zip->open($archivo) !== true) {
        return ['headers' => $fallbackHeaders, 'rows' => []];
    }

    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml) {
        $ss = @simplexml_load_string($ssXml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        if ($ss && isset($ss->si)) {
            foreach ($ss->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } elseif (isset($si->r)) {
                    $text = '';
                    foreach ($si->r as $r) {
                        $text .= (string)$r->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$sheetXml) {
        return ['headers' => $fallbackHeaders, 'rows' => []];
    }

    $sheet = @simplexml_load_string($sheetXml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    if (!$sheet || !isset($sheet->sheetData->row)) {
        return ['headers' => $fallbackHeaders, 'rows' => []];
    }

    $datos = [];
    foreach ($sheet->sheetData->row as $row) {
        $fila = [];
        foreach ($row->c as $c) {
            $value = (string)$c->v;
            $type  = (string)$c->attributes()['t'];
            if ($type === 's') {
                $value = $sharedStrings[(int)$value] ?? $value;
            }
            $fila[] = $value;
        }
        $datos[] = $fila;
    }

    $headers = !empty($datos) ? array_shift($datos) : $fallbackHeaders;
    return ['headers' => $headers, 'rows' => $datos];
}
