<?php

declare(strict_types=1);

return [
    // Push sent to the barber when a client requests a time.
    // Pushes to the client (devices that asked for them after booking or in "Minha conta").
    'client_accepted' => [
        'title' => 'Horário confirmado ✅',
        'body' => ':barbershop confirmou :service em :date às :time.',
    ],
    'client_rejected' => [
        'title' => 'Horário não confirmado',
        'body' => ':barbershop não pôde atender :service em :date às :time. Escolha outro horário.',
    ],
    'client_reminder' => [
        'title' => 'Lembrete: amanhã às :time',
        'body' => ':service na :barbershop, :date às :time.',
    ],
    // Push to the barber moved to another unit of the brand (docs/decisoes/0003).
    'staff_moved' => [
        'title' => 'Você agora atende em :unit',
        'body' => 'A partir de :date sua agenda é a de :unit. Seu login continua o mesmo.',
    ],
    'new_booking' => [
        'title' => 'Novo pedido de agendamento',
        'body' => ':client · :service · :date às :time',
    ],
    // Push sent to the barber and the owner when someone books a client at the panel (the author is not notified).
    'panel_booking' => [
        'title' => 'Novo agendamento na agenda',
        'body' => ':client · :service · :date às :time',
    ],
    // One summary push for a series booked at the panel (D5 = A): the first time and how many were booked.
    'panel_series' => [
        'title' => 'Novo agendamento recorrente na agenda',
        'body' => '{1} :client · :service · :date às :time|[2,*] :client · :service · :count horários a partir de :date às :time',
    ],
    // Push sent to the barber when a client cancels from the client area (the time is free again).
    'booking_cancelled' => [
        'title' => 'Horário cancelado pelo cliente',
        'body' => ':client · :service · :date às :time (horário liberado)',
    ],
];
