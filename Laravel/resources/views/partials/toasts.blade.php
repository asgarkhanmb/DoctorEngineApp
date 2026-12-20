{{-- Messages from the server → toast (js/de-ui.js). Controllers: ->with('Toast', '...') / ->with('ToastError', '...') --}}
@if (session('Toast'))
<div hidden data-de-toast="{{ session('Toast') }}" data-type="success"></div>
@endif
@if (session('ToastError'))
<div hidden data-de-toast="{{ session('ToastError') }}" data-type="error"></div>
@endif
