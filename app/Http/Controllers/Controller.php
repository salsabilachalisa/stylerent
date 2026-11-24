<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    /** Pesan validasi berbahasa Indonesia. */
    protected const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'email' => 'Format :attribute tidak valid.',
        'min.string' => ':attribute minimal :min karakter.',
        'max.string' => ':attribute maksimal :max karakter.',
        'min.numeric' => ':attribute minimal :min.',
        'max.numeric' => ':attribute maksimal :max.',
        'max.file' => 'Ukuran :attribute maksimal :max KB.',
        'unique' => ':attribute sudah terdaftar.',
        'confirmed' => 'Konfirmasi :attribute tidak cocok.',
        'image' => ':attribute harus berupa gambar.',
        'mimes' => 'Format :attribute harus :values.',
        'integer' => ':attribute harus berupa angka bulat.',
        'numeric' => ':attribute harus berupa angka.',
        'in' => ':attribute tidak valid.',
        'regex' => 'Format :attribute tidak valid.',
        'accepted' => ':attribute harus disetujui.',
        'date' => ':attribute bukan tanggal yang valid.',
        'date_format' => ':attribute bukan tanggal yang valid.',
        'file' => ':attribute harus berupa berkas.',
        'string' => ':attribute tidak valid.',
        'boolean' => ':attribute tidak valid.',
        'array' => ':attribute tidak valid.',
        'min.array' => ':attribute minimal :min isian.',
        'between.numeric' => ':attribute harus antara :min dan :max.',
    ];

    protected function validateId(Request $request, array $rules, array $attributes = []): array
    {
        return $request->validate($rules, self::MESSAGES, $attributes);
    }
}
