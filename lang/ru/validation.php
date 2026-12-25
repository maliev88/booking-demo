<?php

return [
    'required' => 'Заполните поле «:attribute».',
    'string' => 'Поле «:attribute» заполнено неверно.',
    'integer' => 'В поле «:attribute» нужно целое число.',
    'date_format' => 'Поле «:attribute» заполнено неверно.',
    'in' => 'Поле «:attribute» заполнено неверно.',
    'distinct' => 'В поле «:attribute» есть повторы.',
    'array' => 'Поле «:attribute» заполнено неверно.',
    'between' => ['numeric' => 'Поле «:attribute»: от :min до :max.'],
    'max' => ['string' => 'Поле «:attribute»: не больше :max символов.'],

    'custom' => [
        'workDays' => ['required' => 'Выберите хотя бы один день.'],
        'startsAt' => ['required' => 'Выберите время.'],
    ],

    'attributes' => [
        'firstName' => 'Имя',
        'lastName' => 'Фамилия',
        'phone' => 'Телефон',
        'businessName' => 'Название бизнеса',
        'timeFrom' => 'С',
        'timeTo' => 'До',
        'format' => 'Формат записи',
        'capacity' => 'Максимум участников',
        'startsAt' => 'Время',
        'workDays' => 'Рабочие дни',
    ],
];
