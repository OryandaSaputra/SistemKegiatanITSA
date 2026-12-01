<?php

namespace App\Console\Commands;

use App\Models\AdminAccessRequest;
use App\Models\Event;
use App\Models\EventApproval;
use App\Models\EventDocument;
use App\Models\EventStatusHistory;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportLegacyItsa extends Command
{
    protected $signature = 'itsa:import-legacy {--files= : Lokasi root project lama untuk menyalin folder public}';
    protected $description = 'Mengimpor data dari database ITSA lama ke skema Laravel baru';

    public function handle(): int
    {
        if (! config('database.connections.legacy.database')) {
            $this->error('Konfigurasi LEGACY_DB_* belum diisi pada file .env.');
            return self::FAILURE;
        }
        $legacy = DB::connection('legacy');
        foreach (['wargaitsa','admin','event'] as $table) {
            if (! $legacy->getSchemaBuilder()->hasTable($table)) {
                $this->error("Tabel legacy {$table} tidak ditemukan.");
                return self::FAILURE;
            }
        }
        $root = rtrim((string)($this->option('files') ?: config('itsa.legacy_files_path','')), DIRECTORY_SEPARATOR);
        $studentMap = [];
        $this->info('Mengimpor akun mahasiswa...');
        foreach ($legacy->table('wargaitsa')->get() as $row) {
            $email = strtolower(trim((string)$row->gmail));
            if (! $email) continue;
            $user = User::updateOrCreate(['email'=>$email], [
                'name'=>$row->nama ?: 'Mahasiswa ITSA','google_id'=>(string)$row->id,
                'avatar'=>$row->picture ?: null,'role'=>'student','status'=>'active',
            ]);
            $birthDate = $row->tanggalLahir && $row->tanggalLahir !== '0000-00-00' ? $row->tanggalLahir : null;
            StudentProfile::updateOrCreate(['user_id'=>$user->id], [
                'student_number'=>(string)$row->id,'gender'=>$row->gender ?: null,
                'generation'=>$row->generasi ?: null,'study_program'=>$row->prodi ?: null,
                'birth_date'=>$birthDate,'phone'=>$row->nohp ?: null,'address'=>$row->alamat ?: null,
            ]);
            $studentMap[(string)$row->id] = $user->id;
        }

        $this->info('Mengimpor akun Admin dan Kaprodi...');
        foreach ($legacy->table('admin')->get() as $row) {
            $username = trim((string)$row->uname);
            if (! $username) continue;
            $role = $row->status === 'kaprodi' ? 'kaprodi' : 'admin';
            $status = trim((string)$row->status) === '' ? 'pending' : 'active';
            $email = trim((string)$row->email) ?: Str::lower($username).'@itsa.local';
            $user = User::updateOrCreate(['username'=>$username], [
                'name'=>$row->nama ?: ucfirst($username),'email'=>$email,
                'password'=>Str::random(48),'role'=>$role,'status'=>$status,
                'class_name'=>$row->kelas ?: null,
            ]);
            if ($status === 'pending') {
                AdminAccessRequest::firstOrCreate(['user_id'=>$user->id], ['class_name'=>$row->kelas ?: '-','status'=>'pending']);
            }
        }

        $stageMap = [
            'checkingPs'=>'proposal_review','revisiPs'=>'proposal_revision','final_Proposal'=>'final_proposal',
            'lpj'=>'lpj_upload','checkingLpj'=>'lpj_review','revisiLpj'=>'lpj_revision','done'=>'completed','tolak'=>'rejected',
        ];
        $decisionMap = ['terima'=>'approved','revisi'=>'revision','tolak'=>'rejected'];
        $this->info('Mengimpor kegiatan dan dokumen...');
        $imported = 0;
        foreach ($legacy->table('event')->get() as $row) {
            $applicantId = $studentMap[(string)$row->id_pengaju] ?? null;
            if (! $applicantId) continue;
            $stage = $stageMap[$row->tahap] ?? 'proposal_review';
            $event = Event::updateOrCreate(['legacy_id'=>(int)$row->id_kegiatan], [
                'applicant_id'=>$applicantId,'event_name'=>$row->nama_kegiatan,
                'event_description'=>$row->desc_kegiatan,'event_date'=>$row->tgl_kegiatan,
                'event_location'=>$row->tempatAcara,'submission_date'=>$row->tglPengajuan,
                'stage'=>$stage,'proposal_cycle'=>1,'lpj_cycle'=>$row->lpj ? 1 : 0,
            ]);
            $proposalType = in_array($stage,['lpj_upload','lpj_review','lpj_revision','completed'],true) ? 'proposal_final' : 'proposal_initial';
            $this->copyLegacyFile($root,'poster',$row->poster,$event,'poster','public',1);
            $this->copyLegacyFile($root,'filePs',$row->proposal,$event,$proposalType,'local',1);
            if ($row->lpj) $this->copyLegacyFile($root,'fileLpj',$row->lpj,$event,'lpj','local',1);

            foreach (['admin'=>'approvalAdminPs','kaprodi'=>'approvalKpPs'] as $role=>$field) {
                EventApproval::updateOrCreate(['event_id'=>$event->id,'document_stage'=>'proposal','reviewer_role'=>$role,'cycle'=>1], [
                    'decision'=>$decisionMap[$row->{$field}] ?? 'pending',
                    'comment'=>$role==='admin' ? ($row->komentarPS ?: null) : ($row->komentarPSKp ?: null),
                ]);
            }
            if ($row->lpj) {
                foreach (['admin'=>'approvalAdminLpj','kaprodi'=>'approvalKpLpj'] as $role=>$field) {
                    EventApproval::updateOrCreate(['event_id'=>$event->id,'document_stage'=>'lpj','reviewer_role'=>$role,'cycle'=>1], [
                        'decision'=>$decisionMap[$row->{$field}] ?? 'pending',
                        'comment'=>$role==='admin' ? ($row->komentarLPJ ?: null) : ($row->komentarLPJKp ?: null),
                    ]);
                }
            }
            EventStatusHistory::firstOrCreate(['event_id'=>$event->id,'action'=>'legacy_import'], [
                'actor_id'=>null,'from_stage'=>null,'to_stage'=>$stage,
                'notes'=>'Data diimpor dari sistem ITSA versi sebelumnya.','created_at'=>now(),
            ]);
            $imported++;
        }
        $this->info("Import selesai. {$imported} kegiatan diproses.");
        $this->warn('Password Admin/Kaprodi dari sistem lama sengaja tidak dipindahkan. Atur ulang password dengan perintah itsa:reset-password.');
        if (! $root) $this->warn('LEGACY_FILES_PATH belum diisi; file dokumen lama tidak disalin. Atur path folder project lama dan jalankan import kembali bila diperlukan.');
        return self::SUCCESS;
    }

    private function copyLegacyFile(string $root, string $folder, ?string $filename, Event $event, string $type, string $disk, int $cycle): void
    {
        if (! $root || ! $filename) return;
        $source = $root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.$folder.DIRECTORY_SEPARATOR.$filename;
        if (! is_file($source)) return;
        $target = "events/{$event->id}/{$type}/".Str::uuid().'-'.basename($filename);
        Storage::disk($disk)->put($target,file_get_contents($source));
        EventDocument::updateOrCreate(['event_id'=>$event->id,'document_type'=>$type,'cycle'=>$cycle,'original_name'=>$filename], [
            'uploaded_by'=>$event->applicant_id,'disk'=>$disk,'path'=>$target,
            'mime_type'=>mime_content_type($source) ?: null,'size'=>filesize($source),
        ]);
    }
}
