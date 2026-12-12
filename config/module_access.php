<?php

return [
    'modules' => [
        'medicine_management' => [
            'label' => 'Medicine Management / គ្រប់គ្រងថ្នាំ',
            'permissions' => ['medicines.view'],
        ],
        'stock_receiving' => [
            'label' => 'Stock Receiving / ទទួលថ្នាំចូល',
            'permissions' => ['stock.receive'],
        ],
        'stock_issuing' => [
            'label' => 'Stock Issuing / បញ្ចេញថ្នាំ',
            'permissions' => ['stock.issue'],
        ],
        'medicine_requests' => [
            'label' => 'Medicine Requests / សំណើសុំថ្នាំ',
            'permissions' => ['requests.manage'],
        ],
        'stock_transfers' => [
            'label' => 'Stock Transfers / ផ្ទេរថ្នាំរវាងឃ្លាំង',
            'permissions' => ['transfers.manage'],
        ],
        'warehouse_management' => [
            'label' => 'Warehouse Management / គ្រប់គ្រងឃ្លាំង',
            'permissions' => ['warehouses.manage'],
        ],
        'warehouse_inventory' => [
            'label' => 'Warehouse Inventory / ស្តុកឃ្លាំង',
            'permissions' => ['medicines.view'],
        ],
        'batch_management' => [
            'label' => 'Batch Management / គ្រប់គ្រង Batch',
            'permissions' => ['batches.manage'],
        ],
        'expiration_management' => [
            'label' => 'Expiration Management / ថ្ងៃផុតកំណត់',
            'permissions' => ['batches.manage'],
        ],
        'supplier_management' => [
            'label' => 'Supplier Management / អ្នកផ្គត់ផ្គង់',
            'permissions' => ['suppliers.manage'],
        ],
        'stock_adjustment' => [
            'label' => 'Stock Adjustment / កែតម្រូវស្តុក',
            'permissions' => ['stock.adjust'],
        ],
        'stock_movement_history' => [
            'label' => 'Stock Movement History / ប្រវត្តិចលនាស្តុក',
            'permissions' => ['reports.view'],
        ],
        'reports' => [
            'label' => 'Reports / របាយការណ៍',
            'permissions' => ['reports.view'],
        ],
    ],
];
