<?php

namespace App\Http\Requests;

/**
 * Konfirmasi impor JSON (F-16): berkas yang sama dengan pratinjau dikirim ulang dan diperiksa ulang penuh,
 * karena basis data bisa berubah sejak pratinjau. Aturan berkas sama dengan pratinjau.
 */
class ImportConfirmRequest extends ImportPreviewRequest {}
