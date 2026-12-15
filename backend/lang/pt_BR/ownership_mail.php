<?php

declare(strict_types=1);

return [
    'requested' => [
        'subject' => ':owner quer passar a conta de :shop para você',
        'intro' => ':owner pediu para passar a conta de :shop para você, como dono da conta.',
        'action' => 'Entre no linkcut, abra a aba Segurança e aceite com a sua senha até :date.',
        'ignore' => 'Se você não quiser, ignore este e-mail: nada muda sem o seu aceite.',
    ],
    'accepted_new_owner' => [
        'subject' => 'Você agora é o dono da conta de :shop',
        'intro' => 'Em :date, você aceitou e passou a ser o dono da conta de :shop. Quem era o dono da conta, :other, continua na equipe como barbeiro.',
        'detail' => 'Agora você gerencia a equipe, as unidades e as configurações da conta.',
    ],
    'accepted_previous_owner' => [
        'subject' => 'A conta de :shop passou para :other',
        'intro' => 'Em :date, :other aceitou ser o dono da conta de :shop.',
        'detail' => 'Você continua na equipe como barbeiro, com a sua ficha ativa. A gestão da equipe e das configurações agora é de :other.',
    ],
];
