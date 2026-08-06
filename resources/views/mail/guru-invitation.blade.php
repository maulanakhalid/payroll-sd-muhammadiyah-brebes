<x-mail::message>
# Selamat datang, {{ $guru->user->name }}

Akun {{ $accountName }} Anda telah dibuat oleh administrator {{ config('app.name') }}.

- **Kode Guru:** {{ $guru->kode_guru }}
- **Email:** {{ $guru->user->email }}
- **Password sementara:** {{ $plainPassword }}

<x-mail::button :url="$loginUrl">
Masuk ke {{ $panelName }}
</x-mail::button>

Demi keamanan, simpan kredensial ini dan segera ubah password melalui menu Profil setelah berhasil masuk.

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
