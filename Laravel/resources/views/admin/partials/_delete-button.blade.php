<form action="{{ $action }}" method="post">
    {{ af() }}
    <button type="submit" class="adm-act is-danger" title="{{ $text ?? 'Sil' }}" aria-label="{{ $text ?? 'Sil' }}" data-confirm="{{ $confirm }}">
        <i class="fa-regular fa-trash-can"></i>
    </button>
</form>
