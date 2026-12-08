<?php

return [
    'receipt_ocr_binary' => env('PAYMENT_RECEIPT_OCR_BINARY', 'tesseract'),
    'receipt_ocr_languages' => env('PAYMENT_RECEIPT_OCR_LANGUAGES', 'vie+eng'),
    'receipt_demo_auto_approve' => env('PAYMENT_RECEIPT_DEMO_AUTO_APPROVE', false),
    'receipt_demo_database' => env('PAYMENT_RECEIPT_DEMO_DATABASE'),
];
