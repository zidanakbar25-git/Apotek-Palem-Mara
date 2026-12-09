@extends('layouts.guest')

@section('title', 'Masuk Sistem')

@section('content')
    <section id="loginView" class="login-screen" aria-label="Halaman Masuk Sistem">
        <div class="login-left">
            <div class="login-brand">
                <x-brand-logo variant="login" />
                <div>
                    <div class="font-extrabold text-[1.05rem] tracking-[0.01em]">Apotek Palem Mara</div>
                    <div class="text-[0.78rem]" style="color: #E6F4EA;">Sistem Informasi Inventaris &amp; Penjualan</div>
                </div>
            </div>

            <div class="login-hero">
                <div>
                    <h1>Pengelolaan Stok, Kasir, dan Laporan Apotek dalam Satu Tempat.</h1>
                    <p>
                        Catat transaksi penjualan, pantau stok dan masa kedaluwarsa obat, kelola penerimaan faktur
                        supplier, serta susun laporan operasional harian Apotek Palem Mara.
                    </p>
                </div>
            </div>

            <div class="login-left-foot">Apotek Palem Mara &bull; Akses Internal Petugas</div>
        </div>

        <div class="login-right">
            <form
                id="loginForm"
                class="card login-card"
                method="POST"
                action="{{ route('login.store') }}"
                novalidate
            >
                @csrf

                <div class="login-card-head">
                    <h2>Masuk ke Akun Anda</h2>
                    <p>Masukkan username dan kata sandi petugas untuk membuka sistem.</p>
                </div>

                @if ($errors->any())
                    <x-alert variant="danger" icon="alert">
                        {{ $errors->first() }}
                    </x-alert>
                @endif

                <div class="form-group">
                    <label for="loginUsername">Username</label>
                    <input
                        type="text"
                        id="loginUsername"
                        name="username"
                        value="{{ old('username') }}"
                        class="input-field"
                        placeholder="Masukkan username"
                        autocomplete="username"
                        autofocus
                        required
                    />
                </div>

                <div class="form-group">
                    <label for="loginPassword">Kata Sandi</label>
                    <div class="password-wrap">
                        <input
                            type="password"
                            id="loginPassword"
                            name="password"
                            class="input-field"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                        />
                        <button
                            type="button"
                            id="toggleLoginPass"
                            class="password-toggle-btn"
                            data-password-toggle="loginPassword"
                            aria-label="Tampilkan kata sandi"
                            aria-pressed="false"
                        >
                            <x-icon name="eye" :size="18" />
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-full min-h-[42px] text-[0.88rem]">
                    Masuk
                </button>

                <div class="login-helper-note">
                    Lupa kata sandi atau akun belum aktif? Hubungi Apoteker penanggung jawab untuk pengelolaan akses.
                </div>
            </form>
        </div>
    </section>
@endsection
