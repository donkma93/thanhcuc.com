<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminAuth;
use App\Models\AdminUser;
use App\KiemTra\Buoi;
use App\KiemTra\Cham;
use App\KiemTra\De;
use App\KiemTra\HocPhan;
use App\KiemTra\HocVien;
use App\KiemTra\Kt;
use App\KiemTra\Quyen;
use App\KiemTra\TongKet;
use App\ThiThuB1\CaiDat;
use App\ThiThuB1\Db;
use App\ThiThuB1\TaiKhoan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Khu Phòng học & thi: đi hết một học phần, và các trường hợp phải chặn. Chạy trên CSDL trong bộ nhớ. */
class PhongHocTest extends TestCase
{
    use RefreshDatabase;

    private array $gv;

    public function createApplication()
    {
        foreach (['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:'] as $k => $v) {
            putenv("$k=$v");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }

        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (!De::co('A1.1', 1)) {
            $this->markTestSkipped('Chưa có đề trong ' . De::thuMuc());
        }
        config(['thi_thu_b1.ai_key' => 'thu', 'thi_thu_b1.ai_url' => 'https://ai.test']);
        CaiDat::ghi('kt_mo', '1');
        CaiDat::ghi('kt_gioi_han', '0');
        $this->gv = TaiKhoan::tao('Cô Hương', '', 'teacher');
        $this->ai('full');
        $this->withCredentials(); // yêu cầu JSON cũng gửi cookie
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Quyen::quen();
        parent::tearDown();
    }

    /* ===== Công cụ ===== */

    private function ai(string ...$muc): void
    {
        $i = 0;
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function ($r) use (&$i, $muc) {
            if (!str_contains($r['messages'][0]['content'], '<kriterien>')) { // thư B1: bộ chấm của phòng thi thử
                $m = $muc[$i++ % count($muc)];
                $y = ['quote' => '', 'covered' => ['full' => 'full', 'half' => 'partial', 'none' => 'missing'][$m], 'note' => '', 'suggestion' => ''];
                $h = ['ok' => true, 'note' => '', 'suggestion' => ''];
                $k = ['full' => 'A', 'half' => 'B', 'none' => 'D'][$m];
                $o = ['sentences' => [], 'points' => [$y, $y, $y, $y], 'form' => ['order' => $h, 'linking' => $h, 'expression' => $h, 'address' => $h], 'c1_reason' => 'Vì sao', 'c2_reason' => 'x', 'c2' => $k, 'c3_reason' => 'x', 'c3' => $k, 'bonus_vocab' => false, 'bonus_length' => false, 'comment' => 'Tốt', 'tips' => ''];

                return Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($o)]]]);
            }
            $n = substr_count(explode('</kriterien>', explode('<kriterien>', $r['messages'][0]['content'])[1])[0], '. ');
            $m = $muc[$i++ % count($muc)];
            if ($m === 'loi') {
                return Http::response(['error' => ['message' => 'x']], 401);
            }
            $o = ['criteria' => array_fill(0, $n, ['quote' => '', 'reason' => 'Vì sao', 'level' => $m]), 'errors' => [['wrong' => 'KHÔNG CÓ TRONG BÀI', 'right' => 'x', 'why' => 'y']], 'suspicion' => 'none', 'comment' => 'Tốt'];

            return Http::response(['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => json_encode($o)]]]);
        });
    }

    private function qt()
    {
        $this->flushCookies();

        $u = AdminUser::firstOrCreate(['email' => 'quan-ly@thu.test'], ['name' => 'Quản lý', 'password' => 'thu-nghiem-2026', 'role' => 'admin', 'is_active' => true])->fresh();

        return $this->withSession(['admin_user' => AdminAuth::phien($u)]);
    }

    private function flushCookies(): void
    {
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
    }

    /** Đăng nhập thật bằng mã hoặc tên và PIN, giữ cookie cho các lượt sau */
    private function la(string $ten, string $pin): void
    {
        $this->flushCookies();
        $r = $this->post('/phong-hoc/dang-nhap', ['name' => $ten, 'pin' => $pin]);
        $r->assertRedirect(route('kt.vao'))->assertSessionMissing('kt_loi');
        $this->withCookie('b1_phien', $r->getCookie('b1_phien')->getValue());
    }

    private function lop(string $hp, array $them = []): object
    {
        $id = Kt::b('lop')->insertGetId($them + ['ten' => "Lớp $hp " . uniqid(), 'hoc_phan' => $hp, 'tao_luc' => Db::luc()]);
        Kt::b('gv_lop')->insert(['lop_id' => $id, 'user_id' => $this->gv['id']]);

        return Kt::b('lop')->where('id', $id)->first();
    }

    private function hv(object $lop, string $ten = 'Nguyễn Thị Lan'): array
    {
        $t = HocVien::tao($ten);
        $t['gd'] = HocVien::vaoLop($t['id'], $lop);

        return $t;
    }

    private function mo(object $lop, int $bai, string $loai = 'chinh', array $gd = []): object
    {
        $this->assertNull(Buoi::mo($lop, $bai, $loai, false, $gd, 'Cô Hương'));

        return Kt::b('buoi')->where('lop_id', $lop->id)->where('trang_thai', 'mo')->first();
    }

    /** Học viên đang đăng nhập làm trọn một bài: đúng $dung câu đầu */
    private function lam(object $buoi, int $dung = 99, string $viet = 'Ich heiße Lan.'): object
    {
        $r = $this->post('/phong-hoc/vao-phong', ['ma' => $buoi->ma_phong])->assertSessionMissing('kt_loi');
        if ($c = $r->getCookie('kt_may')) {
            $this->withCookie('kt_may', $c->getValue());
        }
        $url = $r->headers->get('Location');
        $this->get($url)->assertOk()->assertSee('Bắt đầu làm bài');
        $this->post($url . '/bat-dau')->assertRedirect();
        $this->get($url)->assertOk()->assertDontSee('dap_an', false)->assertDontSee('loi_thoai', false)->assertDontSee('bai_mau', false)->assertDontSee('giai_thich', false);
        $id = (int) basename($url);
        $l = Kt::b('bai_lam')->where('id', $id)->first();
        $tl = [];
        foreach (De::cau(De::lay($l->de)) as $n => $c) {
            $tl[$n] = count($tl) < $dung ? $c['dap_an'] : 'z';
        }
        $this->postJson($url . '/luu', ['tl' => $tl, 'viet' => $viet])->assertOk()->assertJson(['lam' => true]);
        $this->postJson($url . '/nop', ['tl' => $tl, 'viet' => $viet])->assertOk();
        $this->postJson($url . '/cham', [])->assertOk();

        return Kt::b('bai_lam')->where('id', $id)->first();
    }

    /* ===== Đề và chấm ===== */

    /** Mọi đề có trong kho: [học phần, bài, loại] */
    private function moiDe(): array
    {
        $o = [];
        foreach (HocPhan::DS as $hp) {
            foreach (array_keys(HocPhan::BAI) as $b) {
                foreach (array_keys(De::DUOI) as $loai) {
                    if (De::co($hp, $b, $loai)) {
                        $o[] = De::lay(De::maDe($hp, $b, $loai));
                    }
                }
            }
        }

        return $o;
    }

    public function test_moi_de_du_va_dap_an_dung_duoc_diem_toi_da()
    {
        $ds = $this->moiDe();
        $this->assertCount(49, $ds); // 48 đề và một đề dự phòng của Thi cuối B1.2
        foreach ($ds as $de) {
            $id = $de['id'];
            $this->assertFileExists(De::thuMuc("am-thanh/$id.m4a"));
            $cau = De::cau($de);
            $this->assertSame(range(1, count($cau)), array_keys($cau), $id); // số câu liền nhau, không trùng
            if ($de['bai'] < 4) {
                $this->assertSame(HocPhan::baiHoc($de['hoc_phan'], $de['bai']), 'bài ' . $de['bai_hoc'], $id);
            }
            $max = array_map(fn ($t) => (float) $t['toi_da'], $de['viet']['tieu_chi']);
            $d = Cham::tinh($de, array_map(fn ($c) => $c['dap_an'], $cau), Cham::tongViet($de, $max));
            $this->assertEquals(100.0, $d['pt'], $id);
            $this->assertEquals($de['bai'] !== 4 ? 30 : ($de['hoc_phan'] === 'B1.2' ? 225 : (in_array($de['hoc_phan'], ['A1.2', 'A2.2'], true) ? 45 : 50)), $d['max'], $id);
            $this->assertEquals($d['max'], array_sum(array_column($d['kn'], 1)), $id);
            $this->assertEquals(0.0, Cham::tinh($de, [], 0.0)['pt'], $id);
            // Đề gửi cho học viên không được lộ đáp án
            $gui = json_encode(De::congKhai($de), JSON_UNESCAPED_UNICODE);
            foreach (['dap_an', 'giai_thich', 'loi_thoai', 'bai_mau', 'nhan', 'khong', 'kien_thuc', 'tieu_chi', 'goc', 'diem_cau'] as $k) {
                $this->assertStringNotContainsString("\"$k\":", $gui, $id);
            }
            foreach ($cau as $n => $c) {
                $this->assertTrue($c['kieu'] !== 'dien' || trim($c['dap_an']) !== '', "$id câu $n");
                if ($c['kieu'] !== 'dien') { // hiện được cho người đọc, và mọi lựa chọn khác đều là sai
                    $this->assertNotSame('', \App\KiemTra\Trang::traLoi($c, $c['dap_an']));
                    $chu = ['abc' => ['a', 'b', 'c'], 'ab' => ['a', 'b'], 'ds' => ['+', '–']][$c['kieu']] ?? array_merge(array_column($c['lua_chon'], 0), ['x']);
                    $this->assertSame([$c['dap_an']], array_values(array_filter($chu, fn ($x) => Cham::dung($c, $x))), "$id câu $n");
                }
            }
        }
    }

    public function test_diem_bai_viet_theo_tung_trinh_do()
    {
        $b1 = De::lay('b11-1');  // telc A/B/C/D, đổi ra 9 điểm
        foreach ([[[5, 5, 5], 9], [[5, 3, 3], 6.5], [[3, 3, 3], 5.5], [[3, 1, 1], 3], [[0, 5, 5], 0], [[5, 5, 0], 0], [[5, 0, 5], 6]] as [$d, $kq]) {
            $this->assertEquals($kq, Cham::tongViet($b1, $d), implode(',', $d));
        }
        $this->assertEquals(10, Cham::tongViet(De::lay('b11-4'), [5, 5, 5]));
        $a2 = De::lay('a22-4');  // chọn 3 trong 4 ý
        $this->assertEquals(10, Cham::tongViet($a2, [3, 0, 3, 3, 1]));
        $this->assertEquals(8.5, Cham::tongViet($a2, [3, 1.5, 3, 1.5, 1]));
        $this->assertSame(1, Cham::yBo($a2, [3, 0, 3, 3, 1]));
        $this->assertNull(Cham::yBo(De::lay('a12-4'), [3, 0, 3, 1]));
    }

    /** Thi cuối B1.2 là đề telc: Đọc 75, Ngữ pháp 30, Nghe 75, Viết 45 */
    public function test_thi_cuoi_b12_tinh_diem_nhu_telc()
    {
        foreach (['chinh', 'lai', 'du'] as $loai) {
            $de = De::lay(De::maDe('B1.2', 4, $loai));
            $cau = De::cau($de);
            $dung = array_map(fn ($c) => $c['dap_an'], $cau);
            $d = Cham::tinh($de, $dung, Cham::tongViet($de, [5, 3, 3]));
            $this->assertEquals(['nghe' => [75, 75], 'doc' => [75, 75], 'viet' => [33, 45], 'tu_vung' => [30, 30]], $d['kn']);
            $this->assertEquals(213, $d['tong']);
            foreach ([1 => 5, 6 => 5, 11 => 2.5, 21 => 1.5, 31 => 1.5, 41 => 5, 46 => 2.5, 56 => 5] as $n => $diem) { // sai một câu mất đúng điểm của câu đó
                $this->assertEquals(213 - $diem, Cham::tinh($de, [$n => 'z'] + $dung, 33.0)['tong'], "câu $n");
            }
        }
        $this->assertSame(['L', 'G', 'H', 'W'], De::congKhai($de)['thu_tu']);
        $this->assertEquals(9, \App\KiemTra\AiViet::nguongLech(45)); // lệch một bậc (6 điểm) thì chưa cần giáo viên
        $this->assertEquals(2, \App\KiemTra\AiViet::nguongLech(10));
    }

    public function test_thi_cuoi_b12_tranh_de_da_gap_o_nha()
    {
        $lop = $this->lop('B1.2');
        [$moi, $luyen, $thi, $ca] = array_map(fn ($t) => $this->hv($lop, $t), ['Chưa Gặp', 'Luyện Lẻ', 'Thi Thử', 'Gặp Cả Hai']);
        $goc = fn ($loai) => De::lay(De::maDe('B1.2', 4, $loai))['goc'];
        $luyenLe = fn ($u, $de) => Db::b('practice')->insert(['user_id' => $u, 'exam_id' => $de, 'part_id' => 'L1', 'answers' => '{}', 'correct' => 1, 'total' => 5, 'created_at' => Db::luc()]);
        $thiThu = fn ($u, $de) => Db::b('attempts')->insert(['user_id' => $u, 'exam_id' => $de, 'status' => 'doing', 'started_at' => Db::luc(), 'answers' => '{}', 'writing' => '', 'block_times' => '{}']);
        $luyenLe($luyen['id'], $goc('chinh'));
        $thiThu($thi['id'], $goc('lai'));
        $luyenLe($ca['id'], $goc('chinh'));
        $thiThu($ca['id'], $goc('lai'));
        $de = fn ($h, $loai) => Buoi::chonDe($h['id'], 'B1.2', 4, $loai);
        $this->assertSame(['b12-4', 'b12-4-lai', 'b12-4', 'b12-4-du'], [$de($moi, 'chinh'), $de($luyen, 'chinh'), $de($thi, 'chinh'), $de($ca, 'chinh')]);
        $this->assertSame(['b12-4-lai', 'b12-4-lai', 'b12-4-du', 'b12-4-du'], [$de($moi, 'lai'), $de($luyen, 'lai'), $de($thi, 'lai'), $de($ca, 'lai')]);
        $this->assertSame('b12-1', Buoi::chonDe($ca['id'], 'B1.2', 1, 'chinh')); // các bài khác không đổi
        // Làm thật: cả lớp nghe chung, người dùng đề khác thì tự nghe, và lần thi lại không gặp lại đề cũ
        $this->assertNull(Buoi::mo($lop, 4, 'chinh', true, [], 'x'));
        $b = Kt::b('buoi')->where('lop_id', $lop->id)->first();
        foreach ([[$moi, 'b12-4', true], [$luyen, 'b12-4-lai', false], [$ca, 'b12-4-du', false]] as [$h, $ma, $chung]) {
            $this->la($h['ma'], $h['pin']);
            $l = $this->lam($b, 20, '');
            $this->assertSame($ma, $l->de);
            Kt::b('bai_lam')->where('id', $l->id)->update(['trang_thai' => 'lam', 'het_gio' => Db::bayGio()->addHour()->format('Y-m-d H:i:s')]);
            $this->get(route('kt.lam', $l->id))->assertOk()->assertSee('"chung":' . ($chung ? 'true' : 'false'), false);
            Buoi::nop($l->id);
        }
        $this->la('Cô Hương', $this->gv['pin']);
        $this->get("/phong-hoc/giao-vien/lop/$lop->id")->assertOk()->assertSee('khoảng 90 phút sau khi bắt đầu');
        $this->get("/phong-hoc/giao-vien/bai/$l->id")->assertOk()->assertSee('đề dự phòng')->assertDontSee(', bài <', false);
        Buoi::dong($b, 'x');
        $this->assertSame('b12-4-du', $de($luyen, 'lai'));
        $this->la($luyen['ma'], $luyen['pin']);
        $id = Kt::b('bai_lam')->where('user_id', $luyen['id'])->value('id');
        $this->get("/phong-hoc/ket-qua/$id")->assertOk()->assertDontSee('trong sách Menschen')->assertSee('Nghe 3');
    }

    public function test_cham_bi_cat_giua_chung_thi_cham_tiep_luot_hai()
    {
        $lop = $this->lop('B1.1');
        $a = $this->hv($lop, 'Bị Cắt');
        $b = $this->mo($lop, 1);
        $this->ai('full');
        $this->la($a['ma'], $a['pin']);
        $l = $this->lam($b);
        $luot = json_decode($l->cham_viet, true)['luot'];
        $this->assertCount(2, $luot);
        // như lúc máy chủ dừng sau lượt 1
        Kt::b('bai_lam')->where('id', $l->id)->update(['trang_thai' => 'nop', 'phan_tram' => null, 'cham_viet' => json_encode(['luot' => [$luot[0]]]), 'ai_luc' => Db::luc()]);
        $this->assertFalse(\App\KiemTra\AiViet::cham($l->id)); // lượt đang chạy thì không chấm chồng
        Kt::b('bai_lam')->where('id', $l->id)->update(['ai_luc' => Db::bayGio()->subMinutes(6)->format('Y-m-d H:i:s')]);
        $truoc = count(Http::recorded());
        $this->assertTrue(\App\KiemTra\AiViet::cham($l->id));
        $this->assertSame(1, count(Http::recorded()) - $truoc); // chỉ gọi AI thêm một lần
        $this->assertSame('xong', Kt::b('bai_lam')->find($l->id)->trang_thai);
    }

    /** Làm, nộp, chấm, xem kết quả của mọi đề A1.2 đến B1.2, cả đề thi lại */
    public function test_moi_de_lam_duoc_tu_dau_den_ket_qua()
    {
        foreach (array_slice(HocPhan::DS, 1) as $hp) {
            $lop = $this->lop($hp);
            $a = $this->hv($lop, 'Bạn ' . $hp);
            foreach (array_keys(HocPhan::BAI) as $bai) {
                foreach (['chinh', 'lai'] as $loai) {
                    $b = $this->mo($lop, $bai, $loai, [$a['gd']]);
                    $this->la($a['ma'], $a['pin']);
                    $l = $this->lam($b, $loai === 'chinh' ? 3 : 99);
                    $this->assertSame(De::maDe($hp, $bai, $loai), $l->de);
                    $this->assertSame('xong', $l->trang_thai, $l->de . ' ' . $l->ly_do);
                    if ($loai === 'lai') {
                        $this->assertEquals(100, $l->phan_tram, $l->de);
                    }
                    Buoi::dong($b, 'x');
                    $this->get("/phong-hoc/ket-qua/$l->id")->assertOk()->assertDontSee('undefined');
                    $this->la('Cô Hương', $this->gv['pin']);
                    $this->get("/phong-hoc/giao-vien/bai/$l->id")->assertOk()->assertSee('Chốt điểm');
                    $diem = array_map(fn ($t) => (string) $t['toi_da'], De::lay($l->de)['viet']['tieu_chi']);
                    $this->post("/phong-hoc/giao-vien/bai/$l->id", ['diem' => ['7']])->assertSessionHas('kt_loi');
                    $this->post("/phong-hoc/giao-vien/bai/$l->id", ['diem' => $diem])->assertSessionMissing('kt_loi');
                    $this->get("/phong-hoc/giao-vien/lop/$lop->id")->assertOk();
                    Kt::b('bai_lam')->where('id', $l->id)->update(['nop_luc' => Db::bayGio()->subDays(9)->format('Y-m-d H:i:s')]);
                }
            }
            $this->get("/phong-hoc/giao-vien/lop/$lop->id?muc=len-lop")->assertOk()->assertSee('tối đa ' . HocPhan::noi($hp)[0] . ' điểm');
        }
    }

    public function test_thu_b1_hai_luot_lech_hoac_khong_diem_thi_chuyen_giao_vien()
    {
        foreach ([['full', 'none'], ['none', 'none']] as $i => $m) {
            $lop = $this->lop('B1.1');
            $a = $this->hv($lop, "Thư $i");
            $b = $this->mo($lop, 1);
            $this->ai(...$m);
            $this->la($a['ma'], $a['pin']);
            $l = $this->lam($b);
            $this->assertEquals(1, $l->cho_gv);
            $this->assertStringContainsString($i ? 'Bài viết bị 0 điểm' : 'lệch nhau', $l->ly_do);
            $this->assertNull(json_decode($l->diem, true)['viet']); // chưa chốt thì chưa cộng điểm thư
        }
    }

    public function test_o_bieu_mau_nhan_cach_viet_dung_va_tu_choi_cach_sai()
    {
        $c = fn ($id, $n) => De::cau(De::lay($id))[$n];
        // Ví dụ có đáp án thật nên để cạnh đề, không đưa lên GitHub
        foreach (json_decode(file_get_contents(De::thuMuc('thu-o.json')), true) as [$id, $n, $v, $dung]) {
            $this->assertSame((bool) $dung, Cham::dung($c($id, $n), $v), "$id câu $n: $v");
        }
    }

    /* ===== Một học phần trọn vẹn ===== */

    public function test_mot_hoc_phan_tu_tao_lop_den_len_lop()
    {
        // Quản lý tạo lớp, dán danh sách từ Excel có cột số thứ tự
        $this->qt()->post('/admin/phong-hoc/lop-hoc', ['ten' => 'A1.1 – Tối', 'hoc_phan' => 'A1.1', 'gv' => $this->gv['id'], 'ds' => "1\tNguyễn Thị Lan\n2\tTrần Văn Nam\n\n"])->assertRedirect();
        $them = session('kt_them');
        $this->assertCount(2, $them['moi']);
        [$lan, $nam] = $them['moi'];
        $lop = Kt::b('lop')->first();
        $this->get('/admin/phong-hoc/lop-hoc/' . $lop->id)->assertOk();

        foreach ([1, 2, 3, 4] as $bai) {
            $this->la('Cô Hương', $this->gv['pin']);
            $this->get("/phong-hoc/giao-vien/lop/$lop->id")->assertOk()->assertSee('Mở bài cho lớp');
            $this->post("/phong-hoc/giao-vien/lop/$lop->id", ['viec' => 'mo', 'bai' => $bai])->assertSessionMissing('kt_loi');
            $b = Kt::b('buoi')->where('trang_thai', 'mo')->first();
            $this->get("/phong-hoc/giao-vien/lop/$lop->id")->assertOk()->assertSee($b->ma_phong);

            $this->la($lan['ma'], $lan['pin']);
            // Tạm thay mã 4 số bằng chuỗi riêng: số ngẫu nhiên có thể trùng một số khác trong HTML
            Kt::b('buoi')->where('id', $b->id)->update(['ma_phong' => 'MA-PHONG-BI-MAT']);
            $this->get('/phong-hoc/trang-cua-toi')->assertOk()->assertSee('đang mở')->assertDontSee('MA-PHONG-BI-MAT');
            Kt::b('buoi')->where('id', $b->id)->update(['ma_phong' => $b->ma_phong]);
            $l = $this->lam($b);
            $this->assertSame('xong', $l->trang_thai);
            $this->assertEquals(100, $l->phan_tram);
            // Chưa đóng: chưa xem được điểm
            $this->get("/phong-hoc/ket-qua/$l->id")->assertRedirect(route('kt.trang'));
            $t = $this->get('/phong-hoc/trang-cua-toi')->assertOk()->assertSee('Bạn đã nộp bài')->getContent();
            $this->assertSame($bai - 1, substr_count($t, '100%')); // chỉ có điểm các bài đã đóng

            $this->la('trần văn nam', $nam['pin']);
            $this->lam($b, $bai === 4 ? 33 : 20);

            $this->la('Cô Hương', $this->gv['pin']);
            $this->assertStringContainsString('2 trên 2 đã nộp', $this->getJson("/phong-hoc/giao-vien/lop/$lop->id/theo-doi")->assertOk()->json('html'));
            $this->post("/phong-hoc/giao-vien/lop/$lop->id", ['viec' => 'dong'])->assertRedirect();
            $this->get("/phong-hoc/giao-vien/lop/$lop->id")->assertOk()->assertSee('Kết quả ' . HocPhan::BAI[$bai]);

            $this->la($lan['ma'], $lan['pin']);
            $this->get("/phong-hoc/ket-qua/$l->id")->assertOk()->assertSee('Bạn làm đúng tất cả các câu');
        }

        // Nói, tổng kết, gửi duyệt
        $this->la('Cô Hương', $this->gv['pin']);
        $u = "/phong-hoc/giao-vien/lop/$lop->id";
        $g = Kt::b('ghi_danh')->orderBy('id')->get();
        $this->post($u, ['viec' => 'noi', 'noi' => [$g[0]->id => ['14,5'], $g[1]->id => ['16']]])->assertSessionHas('kt_loi');
        $this->post($u, ['viec' => 'noi', 'noi' => [$g[0]->id => ['14,5'], $g[1]->id => ['10']]])->assertSessionMissing('kt_loi');
        $this->get("$u?muc=len-lop")->assertOk()->assertSee('Lên A1.2');
        $this->get("$u?muc=hoc-vien")->assertOk();
        $this->assertEquals(round(100 * .3 + 100 * .5 + 14.5 / 15 * 100 * .2, 1), TongKet::tinh($g[0])['t']);
        $this->get("$u/tong-ket/{$g[1]->id}")->assertOk()->assertSee('Hệ thống gợi ý');
        $this->post("$u/tong-ket/{$g[1]->id}", ['ket_luan' => 'hoc_lai', 'nhan_xet' => ''])->assertSessionHas('kt_loi'); // khác gợi ý phải có lý do
        $this->post("$u/tong-ket/{$g[1]->id}", ['ket_luan' => 'len_kem', 'nhan_xet' => 'Cần nghe thêm mỗi ngày.'])->assertSessionMissing('kt_loi');
        $csv = $this->get("$u/bang-diem.csv")->assertOk()->getContent();
        $this->assertStringContainsString('Trần Văn Nam', $csv);
        $this->post($u, ['viec' => 'gui'])->assertSessionHas('kt_ok');
        $this->post("$u/tong-ket/{$g[1]->id}", ['ket_luan' => 'len', 'nhan_xet' => 'đổi sau khi gửi thì không được'])->assertSessionHas('kt_loi');

        // Quản lý duyệt, chuyển sang A1.2
        $a12 = $this->lop('A1.2');
        $this->qt()->get('/admin/phong-hoc/tong-quan')->assertOk()->assertSee('Duyệt lên lớp');
        $this->get('/admin/phong-hoc/duyet')->assertOk()->assertSee('Cần nghe thêm mỗi ngày.');
        $this->post('/admin/phong-hoc/duyet', ['lop' => $lop->id, 'len' => $a12->id])->assertSessionHas('kt_ok');
        $this->assertSame(['A1.2'], HocVien::dangHoc($lan['id'])->pluck('hoc_phan')->all());
        $this->la($nam['ma'], $nam['pin']);
        $this->get('/phong-hoc/trang-cua-toi')->assertOk()->assertSee('Lộ trình A1.2')->assertSee('Kết quả các học phần trước')->assertSee('Cần nghe thêm mỗi ngày.')->assertDontSee('Lộ trình A1.1');
    }

    /* ===== Chặn ===== */

    public function test_moi_nguoi_chi_vao_duoc_phan_cua_minh()
    {
        $l1 = $this->lop('A1.1');
        $a = $this->hv($l1);
        $b = $this->hv($this->lop('A1.1'), 'Người Lớp Khác');
        $buoi = $this->mo($l1, 1);
        $this->get('/phong-hoc/trang-cua-toi')->assertRedirect(route('kt.vao'));
        $this->la($b['ma'], $b['pin']);
        $this->post('/phong-hoc/vao-phong', ['ma' => $buoi->ma_phong])->assertSessionHas('kt_loi'); // lớp khác, dù biết mã
        $this->get('/phong-hoc/giao-vien')->assertRedirect(route('kt.vao'));
        $this->get('/admin/phong-hoc/tong-quan')->assertRedirect(route('admin.login'));
        $this->la($a['ma'], $a['pin']);
        $this->post('/phong-hoc/vao-phong', ['ma' => '0000'])->assertSessionHas('kt_loi');
        $l = $this->lam($buoi);
        $this->post('/phong-hoc/vao-phong', ['ma' => $buoi->ma_phong])->assertSessionHas('kt_loi'); // đã nộp
        $this->get("/phong-hoc/lam/$l->id/am-thanh")->assertNotFound();
        $this->la($b['ma'], $b['pin']);
        foreach (['ket-qua', 'lam'] as $x) {
            $this->get("/phong-hoc/$x/$l->id")->assertNotFound();
        }
        // Giáo viên khác không thấy lớp, không thấy bài
        $k = TaiKhoan::tao('Thầy Nam', '', 'teacher');
        $this->la('Thầy Nam', $k['pin']);
        $this->get("/phong-hoc/giao-vien/lop/$l1->id")->assertNotFound();
        $this->post("/phong-hoc/giao-vien/lop/$l1->id", ['viec' => 'dong'])->assertNotFound();
        $this->get("/phong-hoc/giao-vien/bai/$l->id")->assertNotFound();
        // Dạy thay còn hạn thì thấy, hết hạn thì thôi
        Kt::b('gv_lop')->insert(['lop_id' => $l1->id, 'user_id' => $k['id'], 'den_ngay' => Db::bayGio()->format('Y-m-d')]);
        $this->get("/phong-hoc/giao-vien/lop/$l1->id")->assertOk();
        Kt::b('gv_lop')->where('user_id', $k['id'])->update(['den_ngay' => Db::bayGio()->subDay()->format('Y-m-d')]);
        $this->get("/phong-hoc/giao-vien/lop/$l1->id")->assertNotFound();
    }

    public function test_nhap_ma_phong_dem_theo_tung_nguoi()
    {
        $lop = $this->lop('A1.1');
        $buoi = $this->mo($lop, 1);
        for ($i = 0; $i < 35; $i++) { // lớp đông, chung một mạng: ai cũng vào được
            $a = $this->hv($lop, "Bạn $i");
            $this->la($a['ma'], $a['pin']);
            $this->post('/phong-hoc/vao-phong', ['ma' => $buoi->ma_phong])->assertSessionMissing('kt_loi');
        }
        $a = $this->hv($lop, 'Dò Mã');
        $this->la($a['ma'], $a['pin']);
        for ($i = 0; $i < 10; $i++) {
            $this->post('/phong-hoc/vao-phong', ['ma' => '0000'])->assertSessionHas('kt_loi', 'Mã phòng chưa đúng. Xem lại mã trên bảng.');
        }
        $this->post('/phong-hoc/vao-phong', ['ma' => $buoi->ma_phong])->assertSessionHas('kt_loi', 'Nhập sai mã quá nhiều lần. Chờ một phút rồi thử lại.');
    }

    public function test_mot_may_het_gio_va_cong_gio()
    {
        $lop = $this->lop('A1.1');
        $a = $this->hv($lop);
        $b = $this->mo($lop, 1);
        $this->la($a['ma'], $a['pin']);
        $r = $this->post('/phong-hoc/vao-phong', ['ma' => $b->ma_phong]);
        $url = $r->headers->get('Location');
        $may = $r->getCookie('kt_may')->getValue();
        $this->withCookie('kt_may', $may)->post("$url/bat-dau");
        $id = (int) basename($url);
        // Máy khác
        $this->withCookie('kt_may', str_repeat('a', 40))->postJson("$url/luu", ['tl' => ['1' => 'a']])->assertStatus(409);
        $this->post('/phong-hoc/vao-phong', ['ma' => $b->ma_phong])->assertSessionHas('kt_loi');
        Kt::b('bai_lam')->where('id', $id)->update(['may' => null]);
        $this->post('/phong-hoc/vao-phong', ['ma' => $b->ma_phong])->assertSessionMissing('kt_loi');
        $this->postJson("$url/luu", ['tl' => ['1' => 'a', '999' => 'x', '2' => ['mảng']], 'nghe' => 30])->assertOk();
        $l = Kt::b('bai_lam')->where('id', $id)->first();
        $this->assertSame('{"1":"a"}', $l->tra_loi);
        $this->assertEquals(30, $l->nghe_giay);
        $this->postJson("$url/luu", ['nghe' => 5])->assertOk();
        $this->assertEquals(30, Kt::b('bai_lam')->where('id', $id)->value('nghe_giay')); // không tua lùi
        // Hết giờ: không nhận thêm, tự nộp với câu đã lưu
        Kt::b('bai_lam')->where('id', $id)->update(['het_gio' => Db::bayGio()->subMinutes(2)->format('Y-m-d H:i:s')]);
        $this->postJson("$url/luu", ['tl' => ['1' => 'b', '2' => 'b']])->assertOk()->assertJson(['lam' => false]);
        $l = Kt::b('bai_lam')->where('id', $id)->first();
        $this->assertSame('{"1":"a"}', $l->tra_loi);
        $this->assertSame('xong', $l->trang_thai); // không viết gì: 0 điểm viết, không cần AI
    }

    public function test_vang_lam_bu_thi_lai_va_vao_muon()
    {
        $lop = $this->lop('A1.1');
        $a = $this->hv($lop);
        $v = $this->hv($lop, 'Bạn Vắng');
        $b = $this->mo($lop, 1);
        $this->la($a['ma'], $a['pin']);
        $this->lam($b, 5);
        Buoi::dong($b, 'x');
        $r = Buoi::canRieng($lop, 1);
        $this->assertSame(['lai', 'bu'], array_column($r, 'viec'));
        $this->assertNotNull($r[0]['tu']);
        $this->assertNotNull(Buoi::mo($lop, 1, 'lai', false, [$a['gd']], 'x')); // chưa đủ 7 ngày
        $this->assertNotNull(Buoi::mo($lop, 1, 'chinh', false, [], 'x'));       // bài chính chỉ mở một lần
        Kt::b('bai_lam')->update(['nop_luc' => Db::bayGio()->subDays(8)->format('Y-m-d H:i:s')]);
        $b2 = $this->mo($lop, 1, 'lai', [$a['gd'], $v['gd']]);
        $this->la($a['ma'], $a['pin']);
        $l = $this->lam($b2);
        $this->assertSame('a11-1-lai', $l->de);
        $this->assertEquals(1, $l->thi_lai);
        $this->la($v['ma'], $v['pin']);
        $this->assertEquals(0, $this->lam($b2)->thi_lai);
        Buoi::dong($b2, 'x');
        $this->assertSame([], Buoi::canRieng($lop, 1)); // thi lại chỉ một lần
        $this->assertSame(100.0, TongKet::tinh(Kt::b('ghi_danh')->where('id', $a['gd'])->first())['bai'][1]); // lấy lần cao hơn
        // Vào lớp sau Bài 1: bài đó không tính
        $m = $this->hv($lop, 'Vào Muộn');
        $this->assertSame('1', Kt::b('ghi_danh')->where('id', $m['gd'])->value('bo_bai'));
        // Chuyển lớp giữa chừng: kết quả đi theo, lớp mới mở lại bài đó thì không phải làm nữa
        $lop2 = $this->lop('A1.1');
        $this->assertSame($a['gd'], HocVien::vaoLop($a['id'], $lop2));
        $this->mo($lop2, 1);
        $this->assertSame([], Buoi::dangMo($a['id']));
    }

    public function test_ai_lech_hoac_loi_thi_chuyen_giao_vien()
    {
        $lop = $this->lop('A1.1');
        $a = $this->hv($lop);
        $this->ai('full', 'none');
        $b = $this->mo($lop, 1);
        $this->la($a['ma'], $a['pin']);
        $l = $this->lam($b);
        $this->assertEquals([1, 'nop', null], [$l->cho_gv, $l->trang_thai, $l->phan_tram]);
        Http::assertSentCount(2);
        foreach (Http::recorded() as [$q]) {
            $this->assertStringNotContainsString($a['name'], $q->body());
        }
        Buoi::dong($b, 'x');
        $this->get("/phong-hoc/ket-qua/$l->id")->assertOk()->assertSee('Đang chấm bài viết');
        $this->la('Cô Hương', $this->gv['pin']);
        $this->get('/phong-hoc/giao-vien/cho-xem')->assertOk()->assertSee('lệch nhau');
        $this->get("/phong-hoc/giao-vien/bai/$l->id")->assertOk()->assertSee('AI lượt 2');
        $this->post("/phong-hoc/giao-vien/bai/$l->id", ['diem' => ['1', '1', '0.5', '3']])->assertSessionHas('kt_loi');
        $this->post("/phong-hoc/giao-vien/bai/$l->id", ['diem' => ['1', '1', '0.5', '0'], 'o' => ['23' => '0'], 'nhan_xet' => 'Khá'])->assertSessionMissing('kt_loi');
        $l = Kt::b('bai_lam')->where('id', $l->id)->first();
        $this->assertEquals(round((26 - 1 + 2.5) / 30 * 100, 1), $l->phan_tram);
        $this->la($a['ma'], $a['pin']);
        $this->get("/phong-hoc/ket-qua/$l->id")->assertOk()->assertSee('27,5 / 30');
        $this->post("/phong-hoc/ket-qua/$l->id/xem-lai", ['ly_do' => 'Câu 3'])->assertSessionHas('kt_ok');
        $this->assertEquals(1, Kt::b('bai_lam')->where('id', $l->id)->value('cho_gv'));
        // Khoá AI hỏng
        $this->ai('loi');
        $b = $this->mo($lop, 2);
        $this->assertEquals(1, $this->lam($b)->cho_gv);
    }

    public function test_sat_moc_thi_cuoi_va_goi_y_tong_ket()
    {
        $lop = $this->lop('A1.1');
        $a = $this->hv($lop);
        $b = $this->mo($lop, 4);
        $this->la($a['ma'], $a['pin']);
        $this->assertEquals(1, $this->lam($b, 25)->cho_gv); // 25 + 5 = 30/50 = 60%
        $tk = function (array $bai, float $v, float $n, array $kn = []) use ($lop) {
            $h = $this->hv($lop, 'HV ' . uniqid());
            $dl = [];
            foreach ($bai + [4 => $v] as $i => $p) {
                if ($p !== null) {
                    $dl[$i] = [(object) ['phan_tram' => $p, 'buoi_tt' => 'dong', 'diem' => json_encode(['kn' => $kn ?: ['nghe' => [6, 10]]])]];
                }
            }
            Kt::b('noi')->insert(['ghi_danh_id' => $h['gd'], 'diem' => $n / 100 * 15, 'toi_da' => 15, 'nguoi' => 'x', 'luc' => Db::luc()]);

            return TongKet::tinh(Kt::b('ghi_danh')->where('id', $h['gd'])->first(), $dl);
        };
        $x = $tk([1 => 80.0, 2 => 70.0, 3 => 60.0], 75, 80);
        $this->assertEquals([74.5, 'len'], [$x['t'], $x['goi_y'][0]]);
        $this->assertSame('len_kem', $tk([1 => 80.0, 2 => 70.0, 3 => 60.0], 75, 80, ['nghe' => [4, 10]])['goi_y'][0]);
        $x = $tk([1 => 90.0, 2 => 90.0, 3 => 90.0], 48, 80); // đạt chung nhưng bài viết dưới sàn
        $this->assertEquals(['thi_lai', [4]], [$x['goi_y'][0], $x['thi_lai_bai']]);
        $x = $tk([1 => 30.0, 2 => 50.0, 3 => 40.0], 65, 62); // hai phần cuối đạt, ba bài kéo xuống
        $this->assertEquals(['thi_lai', [1]], [$x['goi_y'][0], $x['thi_lai_bai']]);
        $x = $tk([1 => 60.0, 2 => 60.0, 3 => 60.0], 70, 40);
        $this->assertTrue($x['thi_lai_noi']);
        $this->assertNull($tk([1 => 80.0, 2 => null, 3 => 80.0], 80, 80)['goi_y']); // vắng một bài: chưa tổng kết
        // Vào sau cả ba bài: 50 : 20
        $h = $this->hv($lop, 'Vào Cuối');
        Kt::b('ghi_danh')->where('id', $h['gd'])->update(['bo_bai' => '1,2,3']);
        Kt::b('noi')->insert(['ghi_danh_id' => $h['gd'], 'diem' => 12, 'toi_da' => 15, 'nguoi' => 'x', 'luc' => Db::luc()]);
        $x = TongKet::tinh(Kt::b('ghi_danh')->where('id', $h['gd'])->first(), [4 => [(object) ['phan_tram' => 66.0, 'buoi_tt' => 'dong', 'diem' => '{"kn":{}}']]]);
        $this->assertEquals(70.0, $x['t']);
    }

    /* ===== Quyền vào khu ôn B1, B2 ===== */

    public function test_quyen_khu_on_theo_lop()
    {
        $ds = ['A1.1' => [0, 0], 'A2.2' => [0, 0], 'B1.1' => [0, 0], 'B1.2' => [1, 0], 'ON-B1' => [1, 0], 'ON-B2' => [0, 1]];
        foreach ($ds as $hp => $dung) {
            $h = $this->hv($this->lop($hp), "HV $hp");
            Quyen::quen();
            $q = Quyen::cua($h['id']);
            $this->assertSame([(bool) $dung[0], (bool) $dung[1]], [$q['b1'], $q['b2']], $hp);
        }
        $h = $this->hv($this->lop('B1.1', ['mo_on_b1' => true]), 'Mở sớm');
        $this->assertTrue(Quyen::cua($h['id'])['b1']);
        $h = $this->hv($this->lop('A1.1'), 'Hai lớp');
        HocVien::vaoLop($h['id'], $this->lop('ON-B2'));
        Quyen::quen();
        $this->assertTrue(Quyen::cua($h['id'])['b2']);
        // Hạn: hết ngày thì hết quyền
        Quyen::cap($h['id'], 'b1', Db::bayGio()->format('Y-m-d'), 'cap');
        $this->assertTrue(Quyen::cua($h['id'])['b1']);
        Quyen::cap($h['id'], 'b1', Db::bayGio()->subDay()->format('Y-m-d'), 'cap');
        $this->assertFalse(Quyen::cua($h['id'])['b1']);
    }

    public function test_cong_tac_gioi_han_va_giu_quyen_tam()
    {
        config(['thi_thu_b1.thu_muc' => env('B1_THU_MUC', storage_path('app/b1'))]);
        $a = $this->hv($this->lop('A1.1'));
        $cu = TaiKhoan::tao('Học Viên Cũ', 'B1', 'student');
        $cu2 = TaiKhoan::tao('Chỉ B2', '', 'student');
        Db::b('vocab'); // có bảng
        Db::caHai('practice')->insert(['user_id' => $cu2['id'], 'exam_id' => 'b2-x'] + $this->cotThua('practice'));
        $this->la($a['ma'], $a['pin']);
        $this->get('/thi-thu-tieng-duc-b1/phong')->assertOk(); // tắt: như trước nay
        $this->qt()->post('/admin/phong-hoc/cai-dat', ['viec' => 'bat_gioi_han'])->assertSessionHas('kt_ok');
        $this->assertTrue(Kt::gioiHan());
        $this->la($a['ma'], $a['pin']);
        foreach (['b1', 'b2'] as $c) {
            $this->get("/thi-thu-tieng-duc-$c/phong")->assertRedirect(route('kt.vao'));
        }
        $this->get('/thi-thu-tieng-duc-b1/so-tu')->assertOk();
        $this->la('Học Viên Cũ', $cu['pin']);
        $this->get('/thi-thu-tieng-duc-b1/phong')->assertOk();
        $q = Quyen::cua($cu2['id']);
        $this->assertSame([false, true], [$q['b1'], $q['b2']]);
        $this->la('Cô Hương', $this->gv['pin']);
        $this->get('/thi-thu-tieng-duc-b1/phong')->assertOk();
    }

    /** Cột bắt buộc khác của bảng, để thêm dòng thử */
    private function cotThua(string $bang): array
    {
        $o = [];
        foreach (\Illuminate\Support\Facades\DB::select("pragma table_info(b1_$bang)") as $c) {
            if ($c->notnull && $c->dflt_value === null && !$c->pk && !in_array($c->name, ['user_id', 'exam_id'], true)) {
                $o[$c->name] = str_contains($c->type, 'int') ? 0 : '[]';
            }
        }

        return $o;
    }

    public function test_khu_dang_an_chi_lop_chay_thu_vao_duoc()
    {
        CaiDat::ghi('kt_mo', '0');
        $a = $this->hv($this->lop('A1.1'));
        $t = $this->hv($this->lop('A1.1', ['thu' => true]), 'Học Viên Thử');
        $this->la($a['ma'], $a['pin']);
        $this->get('/phong-hoc')->assertOk()->assertSee('sắp mở');
        $this->get('/phong-hoc/trang-cua-toi')->assertRedirect(route('kt.vao'));
        $this->la($t['ma'], $t['pin']);
        $this->get('/phong-hoc/trang-cua-toi')->assertOk();
        $this->qt()->post('/admin/phong-hoc/cai-dat', ['viec' => 'bat_gioi_han'])->assertSessionHas('kt_loi');
    }

    /* ===== Tài khoản ===== */

    public function test_trung_ten_dang_nhap_bang_ma()
    {
        $lop = $this->lop('A1.1');
        $a = $this->hv($lop);
        $u = "/admin/phong-hoc/lop-hoc/$lop->id";
        $this->qt()->post($u, ['viec' => 'them', 'ds' => "nguyễn thị  lan\nTC9999\n12345"])->assertRedirect();
        $t = session('kt_them');
        $this->assertCount(1, $t['trung']);
        $this->assertCount(2, $t['loi']);
        $this->get($u)->assertOk()->assertSee('trùng họ tên');
        $this->post($u, ['viec' => 'trung', 'nguoi' => [['ten' => 'Nguyễn Thị Lan', 'chon' => 'moi']]])->assertRedirect();
        $b = session('kt_them')['moi'][0];
        $this->assertNotSame($a['ma'], $b['ma']);
        $this->la($a['ma'], $a['pin']);
        $this->la(strtolower($b['ma']), $b['pin']);
        $this->la('Nguyễn Thị Lan', $b['pin']); // tên trùng: PIN chỉ ra đúng người
        $this->get('/phong-hoc/trang-cua-toi')->assertSee($b['ma']);
        $this->flushCookies();
        $this->post('/phong-hoc/dang-nhap', ['name' => $a['ma'], 'pin' => '000'])->assertSessionHas('kt_loi');
    }

    public function test_quan_ly_doi_lop_bao_luu_va_ket_thuc_lop()
    {
        $lop = $this->lop('B1.2');
        $a = $this->hv($lop);
        $u = "/admin/phong-hoc/hoc-vien/{$a['id']}";
        $this->qt()->get($u)->assertOk()->assertSee('Khu ôn và thi thử telc B1');
        $this->get('/admin/phong-hoc/hoc-vien?tim=lan')->assertOk()->assertSee($a['ma']);
        $this->post($u, ['viec' => 'bao_luu', 'gd' => $a['gd']])->assertSessionHas('kt_ok');
        Quyen::quen();
        $this->assertFalse(Quyen::cua($a['id'])['b1']);
        $this->post($u, ['viec' => 'hoc_tiep', 'gd' => $a['gd']])->assertSessionHas('kt_ok');
        $this->post("/admin/phong-hoc/lop-hoc/$lop->id", ['viec' => 'ket_thuc'])->assertSessionHas('kt_ok');
        Quyen::quen();
        $q = Quyen::cua($a['id']);
        $this->assertTrue($q['b1']);
        $this->assertSame(Db::bayGio()->addMonths(3)->format('Y-m-d'), $q['han']['b1']);
        foreach (['tong-quan', 'lop-hoc', 'hoc-vien', 'duyet', 'cai-dat', 'cho-xem', "lop/$lop->id", "lop-hoc/$lop->id"] as $x) {
            $this->get("/admin/phong-hoc/$x")->assertOk();
        }
        TaiKhoan::xoa($a['id']);
        $this->assertSame(0, Kt::b('ghi_danh')->where('user_id', $a['id'])->count());
    }
}
