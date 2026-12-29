@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container { width: 100% !important; margin-top: 4px; }
    .select2-container .select2-selection--single { height: 38px; border: 1px solid rgba(22,39,73,.15); border-radius: 0.75rem; background: #fff; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; font-size: 0.875rem; padding-left: 12px; padding-right: 40px; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
    .select2-container .select2-selection--multiple { min-height: 38px; border: 1px solid rgba(22,39,73,.15); border-radius: 0.75rem; background: #fff; }
    .select2-container--default .select2-selection--multiple .select2-selection__choice { background: #eef1f7; border: 0; border-radius: 0.5rem; font-size: 0.8125rem; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { pointer-events: none; }
    .select2-container--default .select2-selection--single .select2-selection__clear { position: relative; z-index: 5; cursor: pointer; margin-right: 24px; font-size: 18px; color: #6b7280; }
    .select2-container--default .select2-selection--single .select2-selection__clear:hover { color: #dc2626; }
    .select2-dropdown { border-radius: 0.75rem !important; border: 1px solid #e5e7eb !important; overflow: hidden; font-size: 0.875rem; }
    .select2-container--default .select2-results__option--highlighted[aria-selected] { background: #162749; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    (function () {
        var $ = window.jQuery;
        if (!$ || !$.fn.select2) { return; }
        $('select.js-s2').each(function () {
            var el = $(this);
            el.select2({
                width: '100%',
                placeholder: el.data('ph') || 'Pilih',
                allowClear: !!el.data('clear'),
                tags: !!el.data('tags') || el.prop('multiple'),
                tokenSeparators: el.prop('multiple') ? [','] : []
            });
        });
    })();
</script>
@endpush
