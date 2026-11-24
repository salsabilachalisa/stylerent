<?php

namespace Tests\Feature;

/** Menggantikan ExampleTest bawaan Laravel (yang tidak memakai database) agar tidak gagal. */
class ExampleTest extends StyleRentTestCase
{
    public function test_halaman_beranda_dapat_dibuka(): void
    {
        $this->get('/')->assertOk();
    }
}
