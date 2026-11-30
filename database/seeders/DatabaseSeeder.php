<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SystemSetting::setValue(
            'delay_threshold_hours',
            (string) config('cargotrace.delay_threshold_hours', 0),
            'Batas toleransi keterlambatan (jam) dari jadwal perkiraan tiba'
        );

        // 1. Akun Pengguna Awal (Administrator, Operator Logistik, Customer)
        $admin = User::updateOrCreate(
            ['email' => 'admin@cargotrace.local'],
            [
                'name' => 'Administrator Utama',
                'role' => User::ROLE_ADMIN,
                'company' => 'CargoTrace Indonesia',
                'country' => 'Indonesia',
                'phone' => '+62 21 5550 1001',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        $operator = User::updateOrCreate(
            ['email' => 'operator@cargotrace.local'],
            [
                'name' => 'Operator Logistik Global',
                'role' => User::ROLE_OPERATOR,
                'company' => 'CargoTrace Operasional',
                'country' => 'Indonesia',
                'phone' => '+62 21 5550 1002',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        $customer1 = User::updateOrCreate(
            ['email' => 'customer@cargotrace.local'],
            [
                'name' => 'Pelanggan Ekspor Nusantara',
                'role' => User::ROLE_CUSTOMER,
                'company' => 'PT Ekspor Global Mandiri',
                'country' => 'Indonesia',
                'phone' => '+62 21 5550 2001',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'customer2@cargotrace.local'],
            [
                'name' => 'Mitra Impor Atlantik',
                'role' => User::ROLE_CUSTOMER,
                'company' => 'Samudra Niaga Internasional',
                'country' => 'Singapura',
                'phone' => '+65 6555 2002',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Data Carrier Global (Laut, Udara, Multimoda)
        $carriersData = [
            ['name' => 'Samudera Line Global', 'code' => 'SMDR', 'transport_mode' => 'SEA', 'country' => 'Indonesia', 'contact_email' => 'ops@samudera-contoh.id'],
            ['name' => 'Maersk Line', 'code' => 'MAERSK', 'transport_mode' => 'SEA', 'country' => 'Denmark', 'contact_email' => 'ops@maersk-contoh.com'],
            ['name' => 'MSC Mediterranean', 'code' => 'MSC', 'transport_mode' => 'SEA', 'country' => 'Swiss', 'contact_email' => 'dispatch@msc-contoh.com'],
            ['name' => 'Garuda Cargo Global', 'code' => 'GACARGO', 'transport_mode' => 'AIR', 'country' => 'Indonesia', 'contact_email' => 'kargo@garuda-contoh.id'],
            ['name' => 'DHL Global Forwarding', 'code' => 'DHLGF', 'transport_mode' => 'AIR', 'country' => 'Jerman', 'contact_email' => 'air@dhl-contoh.com'],
            ['name' => 'COSCO Shipping', 'code' => 'COSCO', 'transport_mode' => 'MULTIMODAL', 'country' => 'Tiongkok', 'contact_email' => 'fleet@cosco-contoh.cn'],
        ];

        $carriers = [];
        foreach ($carriersData as $row) {
            $carriers[$row['code']] = Carrier::updateOrCreate(['code' => $row['code']], $row);
        }

        // 3. Lokasi Hub & Pelabuhan di Seluruh Benua Dunia
        $locationsData = [
            // Asia
            ['name' => 'Pelabuhan Tanjung Priok', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'continent' => 'Asia', 'type' => 'PORT', 'latitude' => -6.1025, 'longitude' => 106.8806, 'timezone' => 'Asia/Jakarta'],
            ['name' => 'Pelabuhan Tanjung Perak', 'code' => 'IDSUB', 'city' => 'Surabaya', 'country' => 'Indonesia', 'continent' => 'Asia', 'type' => 'PORT', 'latitude' => -7.2008, 'longitude' => 112.7332, 'timezone' => 'Asia/Jakarta'],
            ['name' => 'PSA Port of Singapore', 'code' => 'SGSIN', 'city' => 'Singapura', 'country' => 'Singapura', 'continent' => 'Asia', 'type' => 'PORT', 'latitude' => 1.2644, 'longitude' => 103.8220, 'timezone' => 'Asia/Singapore'],
            ['name' => 'Pelabuhan Shanghai', 'code' => 'CNSHA', 'city' => 'Shanghai', 'country' => 'Tiongkok', 'continent' => 'Asia', 'type' => 'PORT', 'latitude' => 31.2304, 'longitude' => 121.4737, 'timezone' => 'Asia/Shanghai'],
            ['name' => 'Pelabuhan Tokyo', 'code' => 'JPTYO', 'city' => 'Tokyo', 'country' => 'Jepang', 'continent' => 'Asia', 'type' => 'PORT', 'latitude' => 35.6192, 'longitude' => 139.7755, 'timezone' => 'Asia/Tokyo'],
            // Eropa
            ['name' => 'Pelabuhan Rotterdam', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Belanda', 'continent' => 'Europe', 'type' => 'PORT', 'latitude' => 51.9244, 'longitude' => 4.4777, 'timezone' => 'Europe/Amsterdam'],
            ['name' => 'Pelabuhan Hamburg', 'code' => 'DEHAM', 'city' => 'Hamburg', 'country' => 'Jerman', 'continent' => 'Europe', 'type' => 'PORT', 'latitude' => 53.5461, 'longitude' => 9.9661, 'timezone' => 'Europe/Berlin'],
            ['name' => 'Bandara Kargo Heathrow', 'code' => 'GBLHR', 'city' => 'London', 'country' => 'Inggris', 'continent' => 'Europe', 'type' => 'AIRPORT', 'latitude' => 51.4700, 'longitude' => -0.4543, 'timezone' => 'Europe/London'],
            // Amerika Utara
            ['name' => 'Pelabuhan Los Angeles', 'code' => 'USLAX', 'city' => 'Los Angeles', 'country' => 'Amerika Serikat', 'continent' => 'North America', 'type' => 'PORT', 'latitude' => 33.7405, 'longitude' => -118.2719, 'timezone' => 'America/Los_Angeles'],
            ['name' => 'Pelabuhan New York / Newark', 'code' => 'USNYC', 'city' => 'New York', 'country' => 'Amerika Serikat', 'continent' => 'North America', 'type' => 'PORT', 'latitude' => 40.6681, 'longitude' => -74.0451, 'timezone' => 'America/New_York'],
            ['name' => 'Pelabuhan Vancouver', 'code' => 'CAVAN', 'city' => 'Vancouver', 'country' => 'Kanada', 'continent' => 'North America', 'type' => 'PORT', 'latitude' => 49.2888, 'longitude' => -123.1111, 'timezone' => 'America/Vancouver'],
            // Amerika Selatan
            ['name' => 'Pelabuhan Santos', 'code' => 'BRSSZ', 'city' => 'Santos', 'country' => 'Brasil', 'continent' => 'South America', 'type' => 'PORT', 'latitude' => -23.9618, 'longitude' => -46.3322, 'timezone' => 'America/Sao_Paulo'],
            ['name' => 'Pelabuhan Callao', 'code' => 'PECLL', 'city' => 'Lima / Callao', 'country' => 'Peru', 'continent' => 'South America', 'type' => 'PORT', 'latitude' => -12.0546, 'longitude' => -77.1458, 'timezone' => 'America/Lima'],
            // Afrika
            ['name' => 'Pelabuhan Durban', 'code' => 'ZADUR', 'city' => 'Durban', 'country' => 'Afrika Selatan', 'continent' => 'Africa', 'type' => 'PORT', 'latitude' => -29.8719, 'longitude' => 31.0249, 'timezone' => 'Africa/Johannesburg'],
            ['name' => 'Pelabuhan Tanger-Med', 'code' => 'MAPTM', 'city' => 'Tangier', 'country' => 'Maroko', 'continent' => 'Africa', 'type' => 'PORT', 'latitude' => 35.8800, 'longitude' => -5.5030, 'timezone' => 'Africa/Casablanca'],
            // Timur Tengah
            ['name' => 'Pelabuhan Jebel Ali', 'code' => 'AEJEA', 'city' => 'Dubai', 'country' => 'Uni Emirat Arab', 'continent' => 'Middle East', 'type' => 'PORT', 'latitude' => 25.0113, 'longitude' => 55.0612, 'timezone' => 'Asia/Dubai'],
            ['name' => 'Pelabuhan Jeddah', 'code' => 'SAJED', 'city' => 'Jeddah', 'country' => 'Arab Saudi', 'continent' => 'Middle East', 'type' => 'PORT', 'latitude' => 21.4667, 'longitude' => 39.1500, 'timezone' => 'Asia/Riyadh'],
            // Oseania
            ['name' => 'Pelabuhan Port Botany', 'code' => 'AUSYD', 'city' => 'Sydney', 'country' => 'Australia', 'continent' => 'Oceania', 'type' => 'PORT', 'latitude' => -33.9718, 'longitude' => 151.2093, 'timezone' => 'Australia/Sydney'],
            ['name' => 'Pelabuhan Auckland', 'code' => 'NZAKL', 'city' => 'Auckland', 'country' => 'Selandia Baru', 'continent' => 'Oceania', 'type' => 'PORT', 'latitude' => -36.8427, 'longitude' => 174.7772, 'timezone' => 'Pacific/Auckland'],
        ];

        $locations = [];
        foreach ($locationsData as $loc) {
            $locations[$loc['code']] = Location::updateOrCreate(['code' => $loc['code']], $loc);
        }

        if (Shipment::count() > 0) {
            return;
        }

        $etaService = app(EtaService::class);
        $now = now();

        // 4. Data Pengiriman Sintetis Antarbenua Seluruh Dunia
        $shipmentsBlueprint = [
            [
                'shipment_number' => 'CT-2026-ASIAEU',
                'reference_number' => 'PO-ID-1001',
                'customer' => $customer1,
                'carrier' => $carriers['MAERSK'],
                'origin' => $locations['IDJKT'],
                'destination' => $locations['NLRTM'],
                'current' => $locations['AEJEA'],
                'cargo_type' => 'Komponen Elektronik & Semikonduktor',
                'description' => 'Kontainer 40ft dari Jakarta menuju Rotterdam melalui Singapura dan Dubai.',
                'weight' => 18400,
                'volume' => 64.5,
                'status' => 'IN_TRANSIT',
                'dep' => $now->copy()->subDays(11),
                'exp_arr' => $now->copy()->addDays(6),
                'est_arr' => $now->copy()->addDays(6)->addHours(14),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'IDJKT', 'offset_days' => -11, 'desc' => 'Dokumen ekspor terdaftar di Pelabuhan Tanjung Priok, Jakarta.'],
                    ['status' => 'BOOKED', 'loc' => 'IDJKT', 'offset_days' => -10, 'desc' => 'Ruang kapal dikonfirmasi untuk rute Asia-Eropa.'],
                    ['status' => 'PICKED_UP', 'loc' => 'IDJKT', 'offset_days' => -9, 'desc' => 'Kontainer masuk terminal dan dimuat ke kapal pengangkut.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'SGSIN', 'offset_days' => -7, 'desc' => 'Proses transshipment selesai di Pelabuhan Singapura.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'AEJEA', 'offset_days' => -1, 'desc' => 'Tiba di hub Jebel Ali Dubai; antre sandar akibat kepadatan pelabuhan.'],
                ],
                'exception' => [
                    'type' => 'PORT_CONGESTION',
                    'severity' => 'MEDIUM',
                    'status' => 'INVESTIGATING',
                    'title' => 'Antrean Sandar di Pelabuhan Jebel Ali',
                    'desc' => 'Volume kontainer tinggi menyebabkan keterlambatan bongkar muat sekitar 14 jam.',
                ],
                'items' => [
                    ['sku' => 'ELK-101', 'name' => 'Modul Kontrol Daya Industri', 'qty' => 400, 'weight' => 12000, 'vol' => 42, 'hs' => '8542.31', 'val' => 185000],
                    ['sku' => 'SNS-204', 'name' => 'Sensor Optik Maritim', 'qty' => 250, 'weight' => 6400, 'vol' => 22.5, 'hs' => '9031.80', 'val' => 92000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-NAMOCE',
                'reference_number' => 'PO-US-1002',
                'customer' => $customer1,
                'carrier' => $carriers['COSCO'],
                'origin' => $locations['USLAX'],
                'destination' => $locations['AUSYD'],
                'current' => $locations['NZAKL'],
                'cargo_type' => 'Perangkat Energi Surya',
                'description' => 'Pengiriman lintas Samudra Pasifik dari Los Angeles menuju Sydney.',
                'weight' => 14200,
                'volume' => 48.0,
                'status' => 'IN_TRANSIT',
                'dep' => $now->copy()->subDays(9),
                'exp_arr' => $now->copy()->addDays(4),
                'est_arr' => $now->copy()->addDays(3)->addHours(20),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'USLAX', 'offset_days' => -9, 'desc' => 'Pesanan pengiriman dibuat untuk rute Pasifik.'],
                    ['status' => 'BOOKED', 'loc' => 'USLAX', 'offset_days' => -8, 'desc' => 'Booking kapal kargo disetujui.'],
                    ['status' => 'PICKED_UP', 'loc' => 'USLAX', 'offset_days' => -7, 'desc' => 'Kontainer dimuat di Pelabuhan Los Angeles.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'NZAKL', 'offset_days' => -1, 'desc' => 'Singgah di Pelabuhan Auckland lebih cepat dari jadwal.'],
                ],
                'items' => [
                    ['sku' => 'SOL-50K', 'name' => 'Inverter Panel Surya 50kW', 'qty' => 80, 'weight' => 14200, 'vol' => 48, 'hs' => '8504.40', 'val' => 240000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-EURBRA',
                'reference_number' => 'PO-DE-1003',
                'customer' => $customer1,
                'carrier' => $carriers['MSC'],
                'origin' => $locations['DEHAM'],
                'destination' => $locations['BRSSZ'],
                'current' => $locations['BRSSZ'],
                'cargo_type' => 'Mesin Otomasi Manufaktur',
                'description' => 'Kargo mesin berat dari Jerman menuju Pelabuhan Santos, Brasil.',
                'weight' => 22500,
                'volume' => 70.0,
                'status' => 'CUSTOMS',
                'dep' => $now->copy()->subDays(14),
                'exp_arr' => $now->copy()->subHours(6),
                'est_arr' => $now->copy()->addHours(24),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'DEHAM', 'offset_days' => -14, 'desc' => 'Dokumen ekspor divalidasi di Hamburg.'],
                    ['status' => 'BOOKED', 'loc' => 'DEHAM', 'offset_days' => -13, 'desc' => 'Jadwal kapal menuju Amerika Selatan dikonfirmasi.'],
                    ['status' => 'PICKED_UP', 'loc' => 'DEHAM', 'offset_days' => -12, 'desc' => 'Kontainer dimuat di Terminal Hamburg.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'MAPTM', 'offset_days' => -7, 'desc' => 'Melewati hub transit Tanger-Med, Maroko.'],
                    ['status' => 'CUSTOMS', 'loc' => 'BRSSZ', 'offset_days' => -1, 'desc' => 'Tiba di Pelabuhan Santos; sedang menjalani pemeriksaan bea cukai.'],
                ],
                'exception' => [
                    'type' => 'CUSTOMS_HOLD',
                    'severity' => 'HIGH',
                    'status' => 'OPEN',
                    'title' => 'Penahanan Pemeriksaan Bea Cukai Santos',
                    'desc' => 'Petugas bea cukai meminta verifikasi ulang dokumen HS-Code mesin (+30 jam).',
                ],
                'items' => [
                    ['sku' => 'RBT-X9', 'name' => 'Unit Lengan Robotik Industri', 'qty' => 12, 'weight' => 22500, 'vol' => 70, 'hs' => '8479.50', 'val' => 540000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-CHNAFR',
                'reference_number' => 'PO-CN-1004',
                'customer' => $customer1,
                'carrier' => $carriers['SMDR'],
                'origin' => $locations['CNSHA'],
                'destination' => $locations['ZADUR'],
                'current' => $locations['ZADUR'],
                'cargo_type' => 'Peralatan Medis & Diagnostik',
                'description' => 'Unit pemindai kesehatan dari Shanghai menuju Durban, Afrika Selatan.',
                'weight' => 8900,
                'volume' => 31.2,
                'status' => 'OUT_FOR_DELIVERY',
                'dep' => $now->copy()->subDays(16),
                'exp_arr' => $now->copy()->addHours(12),
                'est_arr' => $now->copy()->addHours(6),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'CNSHA', 'offset_days' => -16, 'desc' => 'Pengiriman dibuat di Terminal Shanghai.'],
                    ['status' => 'BOOKED', 'loc' => 'CNSHA', 'offset_days' => -15, 'desc' => 'Pemesanan rute Samudra Hindia selesai.'],
                    ['status' => 'PICKED_UP', 'loc' => 'CNSHA', 'offset_days' => -14, 'desc' => 'Barang dimuat ke kapal kargo.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'SGSIN', 'offset_days' => -10, 'desc' => 'Melintasi Selat Singapura tepat waktu.'],
                    ['status' => 'CUSTOMS', 'loc' => 'ZADUR', 'offset_days' => -2, 'desc' => 'Bea cukai Durban selesai diproses.'],
                    ['status' => 'OUT_FOR_DELIVERY', 'loc' => 'ZADUR', 'offset_days' => 0, 'desc' => 'Dalam pengantaran darat menuju gudang penerima di Durban.'],
                ],
                'items' => [
                    ['sku' => 'MED-02', 'name' => 'Konsol Diagnostik Medis', 'qty' => 35, 'weight' => 8900, 'vol' => 31.2, 'hs' => '9018.12', 'val' => 310000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-MEAEUR',
                'reference_number' => 'AIR-AE-1005',
                'customer' => $customer1,
                'carrier' => $carriers['GACARGO'],
                'origin' => $locations['AEJEA'],
                'destination' => $locations['GBLHR'],
                'current' => $locations['GBLHR'],
                'cargo_type' => 'Farmasi Rantai Dingin',
                'description' => 'Pengiriman udara prioritas dari Dubai ke London Heathrow.',
                'weight' => 2400,
                'volume' => 11.4,
                'status' => 'DELIVERED',
                'dep' => $now->copy()->subDays(5),
                'exp_arr' => $now->copy()->subDays(2),
                'est_arr' => $now->copy()->subDays(2)->subHours(3),
                'act_arr' => $now->copy()->subDays(2)->subHours(3),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'AEJEA', 'offset_days' => -5, 'desc' => 'Air Waybill diterbitkan di Dubai.'],
                    ['status' => 'BOOKED', 'loc' => 'AEJEA', 'offset_days' => -5, 'desc' => 'Kontainer pendingin udara dipesan.'],
                    ['status' => 'PICKED_UP', 'loc' => 'AEJEA', 'offset_days' => -4, 'desc' => 'Kargo lolos pemeriksaan keamanan dan dimuat ke pesawat.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'SAJED', 'offset_days' => -3, 'desc' => 'Melintasi koridor udara Laut Merah / Jeddah.'],
                    ['status' => 'OUT_FOR_DELIVERY', 'loc' => 'GBLHR', 'offset_days' => -2, 'desc' => 'Lolos bea cukai Bandara Heathrow London.'],
                    ['status' => 'DELIVERED', 'loc' => 'GBLHR', 'offset_days' => -2, 'desc' => 'Diterima lengkap dengan tanda tangan penerima di London.'],
                ],
                'items' => [
                    ['sku' => 'FRM-19', 'name' => 'Paket Vaksin Suhu Terkontrol', 'qty' => 120, 'weight' => 2400, 'vol' => 11.4, 'hs' => '3002.20', 'val' => 420000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-JPNUSA',
                'reference_number' => 'PO-JP-1006',
                'customer' => $customer1,
                'carrier' => $carriers['COSCO'],
                'origin' => $locations['JPTYO'],
                'destination' => $locations['USNYC'],
                'current' => $locations['CAVAN'],
                'cargo_type' => 'Perangkat Optik & Kamera',
                'description' => 'Rute multimoda dari Tokyo melalui Vancouver menuju New York.',
                'weight' => 4600,
                'volume' => 16.8,
                'status' => 'PICKED_UP',
                'dep' => $now->copy()->subDays(4),
                'exp_arr' => $now->copy()->addDays(5),
                'est_arr' => $now->copy()->addDays(5)->addHours(4),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'JPTYO', 'offset_days' => -4, 'desc' => 'Manifest kargo terdaftar di Tokyo.'],
                    ['status' => 'BOOKED', 'loc' => 'JPTYO', 'offset_days' => -3, 'desc' => 'Jadwal multimoda laut-kereta dikonfirmasi.'],
                    ['status' => 'PICKED_UP', 'loc' => 'CAVAN', 'offset_days' => -1, 'desc' => 'Bongkar di Vancouver; penundaan 4 jam akibat angin kencang.'],
                ],
                'exception' => [
                    'type' => 'WEATHER_DELAY',
                    'severity' => 'LOW',
                    'status' => 'RESOLVED',
                    'title' => 'Cuaca Buruk di Pesisir Vancouver',
                    'desc' => 'Operasi derek pelabuhan dihentikan sementara selama 4 jam karena angin kencang.',
                    'resolved' => true,
                ],
                'items' => [
                    ['sku' => 'OPT-70', 'name' => 'Set Lensa Optik Presisi', 'qty' => 60, 'weight' => 4600, 'vol' => 16.8, 'hs' => '9002.11', 'val' => 295000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-PERAUS',
                'reference_number' => 'EXP-PE-1007',
                'customer' => $customer1,
                'carrier' => $carriers['MAERSK'],
                'origin' => $locations['PECLL'],
                'destination' => $locations['AUSYD'],
                'current' => $locations['PECLL'],
                'cargo_type' => 'Komoditas Kopi & Kakao',
                'description' => 'Ekspor hasil bumi dari Pelabuhan Callao, Peru menuju Sydney.',
                'weight' => 19500,
                'volume' => 33.0,
                'status' => 'BOOKED',
                'dep' => $now->copy()->addDays(1),
                'exp_arr' => $now->copy()->addDays(22),
                'est_arr' => $now->copy()->addDays(22),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'PECLL', 'offset_days' => -1, 'desc' => 'Order ekspor didaftarkan di Callao.'],
                    ['status' => 'BOOKED', 'loc' => 'PECLL', 'offset_days' => 0, 'desc' => 'Kontainer kosong diserahkan kepada pengirim.'],
                ],
                'items' => [
                    ['sku' => 'KOP-PE', 'name' => 'Biji Kopi Arabika Ekspor', 'qty' => 300, 'weight' => 19500, 'vol' => 33, 'hs' => '0901.11', 'val' => 118000],
                ],
            ],
            [
                'shipment_number' => 'CT-2026-USAEUR',
                'reference_number' => 'PO-US-1008',
                'customer' => $customer2,
                'carrier' => $carriers['DHLGF'],
                'origin' => $locations['USNYC'],
                'destination' => $locations['NLRTM'],
                'current' => $locations['USNYC'],
                'cargo_type' => 'Suku Cadang Robotika Medis',
                'description' => 'Pengiriman milik Mitra Impor Atlantik (pengujian isolasi hak akses customer).',
                'weight' => 3200,
                'volume' => 12.0,
                'status' => 'IN_TRANSIT',
                'dep' => $now->copy()->subDays(2),
                'exp_arr' => $now->copy()->addDays(3),
                'est_arr' => $now->copy()->addDays(3),
                'events' => [
                    ['status' => 'CREATED', 'loc' => 'USNYC', 'offset_days' => -2, 'desc' => 'Pesanan dibuat oleh Mitra Impor Atlantik.'],
                    ['status' => 'BOOKED', 'loc' => 'USNYC', 'offset_days' => -2, 'desc' => 'Booking kargo udara/laut selesai.'],
                    ['status' => 'PICKED_UP', 'loc' => 'USNYC', 'offset_days' => -1, 'desc' => 'Dijemput di Pelabuhan Newark, New York.'],
                    ['status' => 'IN_TRANSIT', 'loc' => 'USNYC', 'offset_days' => 0, 'desc' => 'Dalam pelayaran melintasi Samudra Atlantik Utara.'],
                ],
                'items' => [
                    ['sku' => 'SRG-10', 'name' => 'Komponen Aktuator Presisi', 'qty' => 90, 'weight' => 3200, 'vol' => 12, 'hs' => '9018.90', 'val' => 360000],
                ],
            ],
        ];

        foreach ($shipmentsBlueprint as $bp) {
            $shipment = new Shipment([
                'shipment_number' => $bp['shipment_number'],
                'reference_number' => $bp['reference_number'],
                'customer_id' => $bp['customer']->id,
                'carrier_id' => $bp['carrier']->id,
                'origin_location_id' => $bp['origin']->id,
                'destination_location_id' => $bp['destination']->id,
                'current_location_id' => $bp['current']->id,
                'cargo_type' => $bp['cargo_type'],
                'description' => $bp['description'],
                'total_weight_kg' => $bp['weight'],
                'total_volume_cbm' => $bp['volume'],
                'current_status' => $bp['status'],
                'expected_departure_at' => $bp['dep'],
                'expected_arrival_at' => $bp['exp_arr'],
                'estimated_arrival_at' => $bp['est_arr'],
                'actual_arrival_at' => $bp['act_arr'] ?? null,
                'created_by' => $operator->id,
            ]);

            $etaService->sync($shipment, save: false);
            $shipment->save();

            foreach ($bp['items'] as $item) {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'sku' => $item['sku'],
                    'name' => $item['name'],
                    'quantity' => $item['qty'],
                    'weight_kg' => $item['weight'],
                    'volume_cbm' => $item['vol'],
                    'hs_code' => $item['hs'],
                    'declared_value_usd' => $item['val'],
                ]);
            }

            foreach ($bp['events'] as $idx => $ev) {
                $loc = $locations[$ev['loc']];
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => $loc->id,
                    'event_type' => 'STATUS_UPDATE',
                    'status' => $ev['status'],
                    'location_name' => "{$loc->name} ({$loc->code}), {$loc->country}",
                    'latitude' => $loc->latitude,
                    'longitude' => $loc->longitude,
                    'description' => $ev['desc'],
                    'occurred_at' => $now->copy()->addDays($ev['offset_days'])->addHours($idx),
                    'created_by' => $operator->id,
                ]);
            }

            if (! empty($bp['exception'])) {
                $ex = $bp['exception'];
                $isResolved = ! empty($ex['resolved']);
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'exception_type' => $ex['type'],
                    'severity' => $ex['severity'],
                    'status' => $ex['status'],
                    'title' => $ex['title'],
                    'description' => $ex['desc'],
                    'resolution_notes' => $isResolved ? 'Cuaca membaik dan pengiriman dilanjutkan kembali.' : null,
                    'detected_at' => $now->copy()->subHours(18),
                    'resolved_at' => $isResolved ? $now->copy()->subHours(12) : null,
                    'reported_by' => $operator->id,
                    'resolved_by' => $isResolved ? $operator->id : null,
                ]);
            }

            AppNotification::create([
                'user_id' => $bp['customer']->id,
                'shipment_id' => $shipment->id,
                'type' => $shipment->is_delayed ? 'DELAY' : 'STATUS',
                'title' => "Pelacakan Aktif: {$shipment->shipment_number}",
                'message' => "Rute {$bp['origin']->city} → {$bp['destination']->city} saat ini berstatus {$shipment->current_status}.",
            ]);
        }

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'INITIAL_DATA_SEEDED',
            'entity_type' => Shipment::class,
            'entity_id' => null,
            'new_values' => ['total_hubs' => count($locations), 'total_shipments' => count($shipmentsBlueprint)],
            'created_at' => now(),
        ]);
    }
}
