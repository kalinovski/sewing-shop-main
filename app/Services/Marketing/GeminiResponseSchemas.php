<?php

namespace App\Services\Marketing;

class GeminiResponseSchemas
{
    public static function schedule(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'title' => ['type' => 'STRING'],
                'days' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'date' => ['type' => 'STRING'],
                            'title' => ['type' => 'STRING'],
                            'notes' => ['type' => 'STRING'],
                            'pins' => [
                                'type' => 'ARRAY',
                                'items' => [
                                    'type' => 'OBJECT',
                                    'properties' => [
                                        'title' => ['type' => 'STRING'],
                                        'format' => ['type' => 'STRING'],
                                        'brief' => ['type' => 'STRING'],
                                    ],
                                    'required' => ['title', 'format', 'brief'],
                                ],
                            ],
                        ],
                        'required' => ['date', 'pins'],
                    ],
                ],
            ],
            'required' => ['days'],
        ];
    }

    public static function productTags(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'tags' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
            ],
            'required' => ['tags'],
        ];
    }
}
