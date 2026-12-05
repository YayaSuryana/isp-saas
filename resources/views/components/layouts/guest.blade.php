{{--
    Sign-in shell shared by /login and the customer password pages. From
    992 px a dark brand panel sits beside the form and says who signs in
    where; below that only the form shows, with its own brand row.
--}}
@props(['title' => null])
<x-layouts.base :title="$title">
    <div class="isp-auth">
        <aside class="isp-auth__intro" aria-labelledby="auth-intro-title">
            <div class="isp-auth__intro-brand">
                <span class="isp-sidebar__mark"><x-isp.icon name="lan" /></span>
                <span class="isp-auth__intro-name">ISP Core</span>
            </div>

            <div class="isp-auth__intro-body">
                <p class="isp-auth__intro-title" id="auth-intro-title">Pelanggan, tagihan, jaringan, dan tiket ISP dalam satu panel.</p>

                <ul class="isp-auth__roles">
                    <li class="isp-auth__role">
                        <span class="isp-auth__role-icon"><x-isp.icon name="space_dashboard" /></span>
                        <span>
                            <span class="isp-auth__role-name">Staf kantor</span>
                            <span class="isp-auth__role-text">Masuk dengan email kantor.</span>
                        </span>
                    </li>
                    <li class="isp-auth__role">
                        <span class="isp-auth__role-icon"><x-isp.icon name="home" /></span>
                        <span>
                            <span class="isp-auth__role-name">Pelanggan</span>
                            <span class="isp-auth__role-text">Masuk dengan email atau ID pelanggan yang tertera di tagihan.</span>
                        </span>
                    </li>
                    <li class="isp-auth__role">
                        <span class="isp-auth__role-icon"><x-isp.icon name="construction" /></span>
                        <span>
                            <span class="isp-auth__role-name">Teknisi lapangan</span>
                            <span class="isp-auth__role-text">Masuk lewat <a href="{{ route('teknisi.login') }}">halaman masuk teknisi</a> di ponsel.</span>
                        </span>
                    </li>
                </ul>
            </div>
        </aside>

        <main class="isp-auth__main">
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
