@extends('layouts.admin')

@section('title', 'Pengaturan SMTP: MultiBasa Admin')
@section('page_title', 'SMTP Mailer')

@section('admin_content')
<div class="space-y-6">
    {{-- Header Banner --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200/80">
        <div>
            <h1 class="text-xl sm:text-2xl font-medium tracking-tight text-slate-900">
                Pengaturan SMTP Mailer
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-normal mt-0.5">
                Konfigurasi server email keluar untuk pengiriman verifikasi akun, License Key, instruksi transfer, dan tautan reset kata sandi.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-mono font-medium {{ !empty($settings['mail_host']) ? 'bg-teal-50 text-teal-800 border border-teal-200/80' : 'bg-amber-50 text-amber-800 border border-amber-200/80' }}">
                <span class="w-1.5 h-1.5 rounded-full {{ !empty($settings['mail_host']) ? 'bg-teal-600' : 'bg-amber-500' }}"></span>
                {{ !empty($settings['mail_host']) ? 'SMTP Terkonfigurasi' : 'Belum Dikonfigurasi' }}
            </span>
        </div>
    </div>

    {{-- Status Alert --}}
    @if(session('status'))
        <div class="p-4 rounded-2xl bg-teal-50 border border-teal-200 text-teal-900 text-xs flex items-center gap-2.5">
            <svg class="w-4 h-4 text-teal-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="font-medium leading-relaxed">{{ session('status') }}</span>
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1">
            <div class="font-medium">Terdapat kesalahan pada isian form:</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left Form Column (2 Cols): SMTP Settings Form --}}
        <form method="POST" action="{{ route('admin.smtp.update') }}" class="lg:col-span-2 space-y-6">
            @csrf

            {{-- Card 1: Driver & Server Koneksi --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a2.25 2.25 0 011.8-1.1h8.9a2.25 2.25 0 011.8 1.1l2.1 3.45a4.5 4.5 0 01.9 2.7" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">Driver &amp; Server Koneksi</h2>
                            <p class="text-xs text-slate-500 font-normal">Pilih protokol driver pengiriman dan parameter host server mail.</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_mailer">
                            Mail Driver / Transport <span class="text-rose-500">*</span>
                        </label>
                        <select id="mail_mailer" name="mail_mailer" required class="arc-input">
                            <option value="smtp" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'smtp' ? 'selected' : '' }}>SMTP (Disarankan — Port 587 / 465)</option>
                            <option value="sendmail" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'sendmail' ? 'selected' : '' }}>Sendmail (Lokal Linux / cPanel Internal)</option>
                            <option value="log" {{ old('mail_mailer', $settings['mail_mailer'] ?? 'smtp') === 'log' ? 'selected' : '' }}>Log (Hanya Catat ke storage/logs/laravel.log — Tanpa Kirim Email)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Pilih SMTP untuk pengiriman menggunakan layanan email nyata (Google Workspace, cPanel, Amazon SES, Brevo, dll).</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block font-medium text-slate-700 mb-1" for="mail_host">
                                SMTP Host
                            </label>
                            <input id="mail_host" name="mail_host" type="text"
                                   value="{{ old('mail_host', $settings['mail_host'] ?? '') }}"
                                   placeholder="smtp.gmail.com atau mail.domainanda.com"
                                   class="arc-input font-mono !text-xs">
                            <p class="text-[11px] text-slate-400 mt-1">Alamat hostname server mail outgoing Anda.</p>
                        </div>

                        <div>
                            <label class="block font-medium text-slate-700 mb-1" for="mail_port">
                                Port SMTP
                            </label>
                            <input id="mail_port" name="mail_port" type="number" min="1" max="65535"
                                   value="{{ old('mail_port', $settings['mail_port'] ?? '587') }}"
                                   placeholder="587"
                                   class="arc-input font-mono !text-xs">
                            <p class="text-[11px] text-slate-400 mt-1">Umumnya 587 (TLS) atau 465 (SSL).</p>
                        </div>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_encryption">
                            Enkripsi Keamanan
                        </label>
                        <select id="mail_encryption" name="mail_encryption" class="arc-input">
                            <option value="tls" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'tls' ? 'selected' : '' }}>TLS (STARTTLS — Standar Port 587)</option>
                            <option value="ssl" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'ssl' ? 'selected' : '' }}>SSL (SMTPS — Standar Port 465)</option>
                            <option value="none" {{ old('mail_encryption', $settings['mail_encryption'] ?? 'tls') === 'none' ? 'selected' : '' }}>None (Tanpa Enkripsi — Tidak Disarankan)</option>
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Pastikan jenis enkripsi cocok dengan nomor port yang Anda gunakan.</p>
                    </div>
                </div>
            </div>

            {{-- Card 2: Kredensial Autentikasi --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">Kredensial Autentikasi SMTP</h2>
                            <p class="text-xs text-slate-500 font-normal">Nama pengguna dan kata sandi otorisasi akun server mail.</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_username">
                            Username / Email Login
                        </label>
                        <input id="mail_username" name="mail_username" type="text"
                               value="{{ old('mail_username', $settings['mail_username'] ?? '') }}"
                               placeholder="admin@multibasa.com atau apikey"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">Alamat email lengkap atau username autentikasi SMTP.</p>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_password">
                            Password / App Password
                        </label>
                        <input id="mail_password" name="mail_password" type="password"
                               placeholder="{{ !empty($settings['mail_password']) ? '•••••••• (tersimpan)' : 'Kata sandi akun mail' }}"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">
                            {{ !empty($settings['mail_password']) ? 'Kosongkan jika tidak ingin mengubah kata sandi yang tersimpan.' : 'Masukkan kata sandi atau App Password 16 digit.' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Card 3: Identitas Pengirim (From Header) --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0017.25 4.5h-10.5A2.25 2.25 0 004.5 6.75m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">Identitas Pengirim (From)</h2>
                            <p class="text-xs text-slate-500 font-normal">Nama dan alamat email yang akan muncul pada kotak masuk penerima.</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_from_address">
                            Alamat Email Pengirim (From Address)
                        </label>
                        <input id="mail_from_address" name="mail_from_address" type="email"
                               value="{{ old('mail_from_address', $settings['mail_from_address'] ?? 'noreply@multibasa.com') }}"
                               placeholder="noreply@multibasa.com"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">Disarankan sama dengan domain server mail agar terhindar dari spam.</p>
                    </div>

                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="mail_from_name">
                            Nama Pengirim (From Name)
                        </label>
                        <input id="mail_from_name" name="mail_from_name" type="text"
                               value="{{ old('mail_from_name', $settings['mail_from_name'] ?? 'MultiBasa') }}"
                               placeholder="MultiBasa License Server"
                               class="arc-input !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">Nama pengenal yang tampil di aplikasi peramban email pelanggan.</p>
                    </div>
                </div>
            </div>

            {{-- Submit Button --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="arc-btn-primary !px-5 !py-2.5 !text-xs inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>Simpan Pengaturan SMTP</span>
                </button>
            </div>
        </form>

        {{-- Right Column (1 Col): Test Email Card & Setup Tips --}}
        <div class="space-y-6">
            {{-- Card: Kirim Email Uji Coba --}}
            <div class="arc-card p-6 bg-white border border-slate-200/90 shadow-2xs space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="p-1.5 rounded-lg bg-teal-50 text-teal-800 border border-teal-200/80">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-medium text-slate-900">Uji Coba Pengiriman</h2>
                            <p class="text-xs text-slate-500 font-normal">Kirim email tes secara langsung.</p>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.smtp.test') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-medium text-slate-700 mb-1" for="test_email">
                            Kirim Email Tes ke: <span class="text-rose-500">*</span>
                        </label>
                        <input id="test_email" name="test_email" type="email" required
                               value="{{ old('test_email', auth()->user()->email) }}"
                               placeholder="email-anda@domain.com"
                               class="arc-input font-mono !text-xs">
                        <p class="text-[11px] text-slate-400 mt-1">Masukkan alamat email aktif untuk memeriksa penerimaan pesan.</p>
                    </div>

                    <button type="submit" class="arc-btn-secondary !w-full !py-2.5 !text-xs text-center inline-flex items-center justify-center gap-2">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                        </svg>
                        <span>Kirim Email Uji Coba</span>
                    </button>
                </form>
            </div>

            {{-- Card: Panduan Konfigurasi Populer --}}
            <div class="arc-card p-6 bg-slate-50/70 border border-slate-200/90 shadow-2xs space-y-4">
                <div class="border-b border-slate-200/80 pb-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600">Panduan Konfigurasi Populer</h3>
                </div>

                <div class="space-y-3 text-[11px] text-slate-600">
                    <div class="p-3 bg-white rounded-xl border border-slate-200/70 space-y-1">
                        <div class="font-medium text-slate-900">Google Workspace / Gmail</div>
                        <p class="text-slate-500 leading-relaxed">
                            Host: <code class="font-mono text-teal-800">smtp.gmail.com</code> | Port: <code class="font-mono text-teal-800">587</code> (TLS).
                            Wajib aktifkan 2FA &amp; buat <strong class="text-slate-800">App Password</strong> 16-karakter di Akun Google Anda.
                        </p>
                    </div>

                    <div class="p-3 bg-white rounded-xl border border-slate-200/70 space-y-1">
                        <div class="font-medium text-slate-900">cPanel / DirectAdmin Webmail</div>
                        <p class="text-slate-500 leading-relaxed">
                            Host: <code class="font-mono text-teal-800">mail.domainanda.com</code> | Port: <code class="font-mono text-teal-800">465</code> (SSL) atau <code class="font-mono text-teal-800">587</code> (TLS).
                            Gunakan alamat email webmail dan password kotak surat Anda.
                        </p>
                    </div>

                    <div class="p-3 bg-white rounded-xl border border-slate-200/70 space-y-1">
                        <div class="font-medium text-slate-900">Brevo / Mailgun / Amazon SES</div>
                        <p class="text-slate-500 leading-relaxed">
                            Gunakan kredensial SMTP yang disediakan di dashboard penyedia Anda. Port standar adalah <code class="font-mono text-teal-800">587</code> dengan enkripsi TLS.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
