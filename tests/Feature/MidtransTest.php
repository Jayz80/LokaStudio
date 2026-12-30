<?php

namespace Tests\Feature;

use App\Services\MidtransService;
use Tests\TestCase;

class MidtransTest extends TestCase
{
    public function test_tanda_tangan_webhook(): void
    {
        config(['midtrans.server_key' => 'kunci-uji']);
        $d = ['order_id' => 'A-1', 'status_code' => '200', 'gross_amount' => '1000.00'];
        $d['signature_key'] = hash('sha512', 'A-12001000.00kunci-uji');

        $this->assertTrue((new MidtransService)->tandaTanganValid($d));
        $d['gross_amount'] = '1.00';
        $this->assertFalse((new MidtransService)->tandaTanganValid($d));
        $this->postJson('/webhook/midtrans', $d)->assertForbidden();
    }
}
