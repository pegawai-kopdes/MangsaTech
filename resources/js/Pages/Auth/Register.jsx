import { useState } from 'react';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Register() {
    const { data, setData, post, processing, errors, reset, setError, clearErrors } = useForm({
        nama: '',
        nama_usaha: '',
        alamat: '',
        deskripsi: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const [langkah, setLangkah] = useState(1);

    const submit = (e) => {
        e.preventDefault();

        if (langkah === 1) {
            clearErrors('nama', 'email', 'password', 'password_confirmation');
            const pesan = {};
            if (!data.nama.trim()) pesan.nama = 'Nama lengkap wajib diisi.';
            if (!data.email.trim()) pesan.email = 'Email wajib diisi.';
            if (!data.password) pesan.password = 'Kata sandi wajib diisi.';
            if (data.password !== data.password_confirmation) {
                pesan.password_confirmation = 'Konfirmasi kata sandi tidak cocok.';
            }
            if (Object.keys(pesan).length) {
                setError(pesan);
                return;
            }
            setLangkah(2);
            return;
        }

        post(route('register'), {
            onError: (pesan) => {
                if (pesan.nama || pesan.email || pesan.password) {
                    setLangkah(1);
                }
            },
            onSuccess: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Daftar Owner" />

            <form noValidate onSubmit={submit}>
                <fieldset hidden={langkah !== 1}>
                    <legend>1. Data akun</legend>
                    <div>
                        <InputLabel htmlFor="nama" value="Nama lengkap" />

                        <TextInput
                            id="nama"
                            name="nama"
                            value={data.nama}
                            className="mt-1 block w-full"
                            autoComplete="name"
                            isFocused={true}
                            onChange={(e) => setData('nama', e.target.value)}
                            required
                        />

                        <InputError message={errors.nama} className="mt-2" />
                    </div>

                    <div className="mt-4">
                        <InputLabel htmlFor="email" value="Email" />

                        <TextInput
                            id="email"
                            type="email"
                            name="email"
                            value={data.email}
                            className="mt-1 block w-full"
                            autoComplete="username"
                            onChange={(e) => setData('email', e.target.value)}
                            required
                        />

                        <InputError message={errors.email} className="mt-2" />
                    </div>

                    <div className="mt-4">
                        <InputLabel htmlFor="password" value="Kata sandi" />

                        <TextInput
                            id="password"
                            type="password"
                            name="password"
                            value={data.password}
                            className="mt-1 block w-full"
                            autoComplete="new-password"
                            onChange={(e) => setData('password', e.target.value)}
                            required
                        />

                        <InputError message={errors.password} className="mt-2" />
                    </div>

                    <div className="mt-4">
                        <InputLabel
                            htmlFor="password_confirmation"
                            value="Konfirmasi kata sandi"
                        />

                        <TextInput
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            value={data.password_confirmation}
                            className="mt-1 block w-full"
                            autoComplete="new-password"
                            onChange={(e) =>
                                setData('password_confirmation', e.target.value)
                            }
                            required
                        />

                        <InputError
                            message={errors.password_confirmation}
                            className="mt-2"
                        />
                    </div>
                </fieldset>

                <fieldset hidden={langkah !== 2}>
                    <legend>2. Data usaha</legend>
                    {[
                        ['nama_usaha', 'Nama usaha'],
                        ['alamat', 'Alamat (opsional)'],
                        ['deskripsi', 'Deskripsi (opsional)'],
                    ].map(([key, label]) => (
                        <div className="mt-4" key={key}>
                            <InputLabel htmlFor={key} value={label} />
                            <TextInput
                                id={key}
                                name={key}
                                value={data[key]}
                                className="mt-1 block w-full"
                                onChange={(e) => setData(key, e.target.value)}
                                required={key === 'nama_usaha'}
                            />
                            <InputError message={errors[key]} className="mt-2" />
                        </div>
                    ))}
                    <button type="button" className="mt-4 text-sm underline"
                        disabled={processing} onClick={() => setLangkah(1)}>
                        Kembali
                    </button>
                </fieldset>

                <div className="mt-4 flex items-center justify-end">
                    <Link
                        href={route('login')}
                        className="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Sudah punya akun?
                    </Link>

                    <PrimaryButton className="ms-4" disabled={processing}>
                        {langkah === 1 ? 'Lanjut' : 'Daftar'}
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}
