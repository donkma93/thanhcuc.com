<?php

namespace App\Console\Commands;

use App\ThiThuB1\Kho;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Chép đề từ thư mục "data" của app thi cũ (exams, audio, luyen-viet.json, de-an.json) vào web. Chạy lại được nhiều lần. */
class B1NhapDe extends Command
{
    protected $signature = 'b1:nhap-de {nguon : Thư mục data của app thi, vd. "../app/data"}';
    protected $description = 'Thi thử B1: nhập hoặc cập nhật kho đề và file nghe';

    public function handle(): int
    {
        $nguon = realpath($this->argument('nguon'));
        $ds = $nguon ? glob("$nguon/exams/*.json") : [];
        if (!$ds) {
            $this->error('Không thấy exams/*.json trong thư mục này.');

            return 1;
        }
        File::ensureDirectoryExists(Kho::thuMuc('exams'));
        File::ensureDirectoryExists(Kho::thuMuc('audio'));
        // Chặn mở thẳng đề và đáp án nếu hosting trỏ tên miền vào thư mục gốc của Laravel
        File::put(Kho::thuMuc('.htaccess'), "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");

        $giuDe = $giuNghe = [];
        $thieu = 0;
        foreach ($ds as $f) {
            $e = json_decode(File::get($f), true);
            if (!is_array($e) || !preg_match('/^[a-z0-9_-]{1,20}$/i', $e['id'] ?? '')) {
                $this->warn('Bỏ qua ' . basename($f) . ': không đọc được.');
                continue;
            }
            $ten = [];
            foreach ($e['parts'] as $pid => &$p) {
                if (empty($p['audio'])) {
                    continue;
                }
                // Đặt lại tên file nghe cho gọn, không dấu, để tải lên hosting không bị hỏng tên
                if (!isset($ten[$p['audio']])) {
                    $goc = "$nguon/audio/" . rawurldecode(preg_replace('#^/?audio/#', '', $p['audio']));
                    $moi = "{$e['id']}-" . strtolower($pid) . '.' . strtolower(pathinfo($goc, PATHINFO_EXTENSION));
                    $ten[$p['audio']] = $moi;
                    $giuNghe[] = $moi;
                    $dich = Kho::thuMuc("audio/$moi");
                    if (!is_file($goc)) {
                        $this->warn("Thiếu file nghe của {$e['id']} $pid");
                        $thieu++;
                    } elseif (!is_file($dich) || filesize($dich) !== filesize($goc) || md5_file($dich) !== md5_file($goc)) {
                        File::copy($goc, $dich);
                    }
                }
                $p['audio'] = 'audio/' . $ten[$p['audio']];
            }
            unset($p);
            File::put(Kho::thuMuc("exams/{$e['id']}.json"), json_encode($e, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
            $giuDe[] = "{$e['id']}.json";
        }
        foreach (['luyen-viet.json', 'de-an.json'] as $f) {
            is_file("$nguon/$f") ? File::copy("$nguon/$f", Kho::thuMuc($f)) : $this->warn("Không có $f");
        }
        // Đề đã gỡ khỏi nguồn thì gỡ ở đây
        foreach (['exams' => $giuDe, 'audio' => $giuNghe] as $d => $giu) {
            foreach (File::files(Kho::thuMuc($d)) as $f) {
                if (!in_array($f->getFilename(), $giu, true)) {
                    File::delete($f->getPathname());
                }
            }
        }
        Kho::xoaNhoTam();
        $this->info(count($giuDe) . ' đề, ' . count($giuNghe) . ' file nghe, ' . count(Kho::viet()) . ' đề Luyện Viết, ' . count(Kho::an()) . ' đề đang ẩn.');

        return $thieu ? 1 : 0;
    }
}
