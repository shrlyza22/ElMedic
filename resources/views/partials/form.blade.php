{{-- Data untuk public/js/elmedic.js: teks validasi, error dari server, dan isian terakhir --}}
@php
    $lama = collect(session()->getOldInput())->reject(fn ($v, $k) => str_contains($k, 'password') || in_array($k, ['_token', '_method']));
    $formConfig = [
        'pesan' => [
            'required' => trans('validation.required'),
            'email' => trans('validation.email'),
            'min_string' => trans('validation.min.string'),
            'min_numeric' => trans('validation.min.numeric'),
            'max_numeric' => trans('validation.max.numeric'),
            'confirmed' => __('Konfirmasi password tidak sama.'),
        ],
        'atribut' => trans('validation.attributes'),
        'errors' => (object) $errors->getMessages(),
        'form' => $lama->get('_form'),
        'lama' => (object) $lama->except('_form')->all(),
    ];
@endphp
<script type="application/json" id="form-config">{!! json_encode($formConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/elmedic.js') }}?v={{ filemtime(public_path('js/elmedic.js')) }}"></script>
