<?php

/*
| Mensajes de validación en español para las reglas que usa la API.
| Para el set completo: composer require laravel-lang/common --dev && php artisan lang:update
*/

return [
    'array' => 'El campo :attribute debe ser una lista.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'distinct' => 'El campo :attribute tiene un valor duplicado.',
    'email' => 'El campo :attribute debe ser un correo electrónico válido.',
    'enum' => 'El valor seleccionado en :attribute no es válido.',
    'exists' => 'El :attribute seleccionado no existe.',
    'in' => 'El valor seleccionado en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'array' => 'El campo :attribute no debe tener más de :max elementos.',
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elementos.',
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'password' => [
        'letters' => 'El campo :attribute debe contener al menos una letra.',
        'mixed' => 'El campo :attribute debe contener al menos una mayúscula y una minúscula.',
        'numbers' => 'El campo :attribute debe contener al menos un número.',
        'symbols' => 'El campo :attribute debe contener al menos un símbolo.',
        'uncompromised' => 'El :attribute proporcionado apareció en una filtración de datos. Elija otro.',
    ],
    'present' => 'El campo :attribute debe estar presente.',
    'prohibited' => 'El campo :attribute no está permitido.',
    'regex' => 'El formato del campo :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'El valor del campo :attribute ya está en uso.',

    'attributes' => [
        'name' => 'nombre',
        'display_name' => 'nombre del perfil',
        'description' => 'descripción',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'role_id' => 'perfil',
        'is_active' => 'estado',
        'device_name' => 'dispositivo',
        'key' => 'clave',
        'parent_id' => 'módulo padre',
        'icon' => 'icono',
        'route' => 'ruta',
        'order' => 'orden',
        'format' => 'formato',
        'permissions' => 'permisos',
        'permissions.*.module_id' => 'módulo',
        'permissions.*.actions' => 'acciones',
        'permissions.*.actions.*' => 'acción',
        'first_name' => 'nombre',
        'last_name' => 'apellidos',
        'curp' => 'CURP',
        'rfc' => 'RFC',
        'birth_date' => 'fecha de nacimiento',
        'position' => 'puesto',
        'address' => 'dirección',
        'personal_email' => 'correo personal',
        'institutional_email' => 'correo institucional',
        'phone' => 'número telefónico',
        'emergency_contact_name' => 'nombre del contacto de emergencia',
        'emergency_contact_phone' => 'teléfono del contacto de emergencia',
    ],

    'before' => 'El campo :attribute debe ser una fecha anterior a :date.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña actual es incorrecta.',
    'date' => 'El campo :attribute debe ser una fecha válida.',
    'date_format' => 'El campo :attribute debe tener el formato :format.',
    'different' => 'El campo :attribute debe ser distinto de :other.',
    'size' => [
        'string' => 'El campo :attribute debe tener :size caracteres.',
    ],
];
