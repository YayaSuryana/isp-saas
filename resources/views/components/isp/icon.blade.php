{{--
    Material Symbols Outlined icon, inlined as SVG from resources/icons
    (copied from @material-symbols/svg-400; add new icons there).
--}}
@props(['name'])
@php($svg = file_get_contents(resource_path("icons/{$name}.svg")))
<span {{ $attributes->class(['isp-icon']) }} aria-hidden="true">{!! str_replace('<svg ', '<svg focusable="false" fill="currentColor" ', preg_replace('/ (width|height)="\d+"/', '', $svg)) !!}</span>
