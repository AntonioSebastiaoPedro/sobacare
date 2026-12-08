<?php

return [
    // URL da interface (Next): links nos e-mails (redefinir senha, consultas).
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:31300'),
    // Versão dos termos de uso / política de privacidade aceite no registo (Lei n.º 22/11).
    'versao_termos' => '1.0',
    'notificacoes' => [
        'whatsapp_driver' => env('NOTIFY_WHATSAPP_DRIVER', 'log'),
        'sms_driver' => env('NOTIFY_SMS_DRIVER', 'log'),
        'lembrete_horas' => (int) env('APPOINTMENT_REMINDER_HOURS', 24),
    ],
    'marcacoes' => [
        // Até quantas horas antes o utente pode cancelar ou reagendar pelo portal.
        'prazo_alteracao_horas' => (int) env('MARCACOES_PRAZO_ALTERACAO_HORAS', 2),
    ],
    'agenda' => [
        // Antecedência mínima (minutos) para marcar uma vaga: não se oferecem horários "para daqui a 5 minutos".
        'antecedencia_min' => (int) env('AGENDA_ANTECEDENCIA_MIN', 60),
    ],
    // As 21 províncias de Angola (divisão político-administrativa de 2024).
    'provincias' => [
        'Bengo', 'Benguela', 'Bié', 'Cabinda', 'Cuando', 'Cubango', 'Cuanza Norte', 'Cuanza Sul', 'Cunene',
        'Huambo', 'Huíla', 'Icolo e Bengo', 'Luanda', 'Lunda Norte', 'Lunda Sul', 'Malanje', 'Moxico',
        'Moxico Leste', 'Namibe', 'Uíge', 'Zaire',
    ],
    'seed' => [
        'superadmin_email' => env('SEED_SUPERADMIN_EMAIL', 'root@sobacare.ao'),
        'superadmin_password' => env('SEED_SUPERADMIN_PASSWORD', 'password'),
    ],
];
