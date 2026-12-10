@props(['target' => 'password', 'confirm' => 'password_confirmation'])
<ul class="list-unstyled small bg-light border rounded p-2 mb-3 password-rules" data-password-rules="{{ $target }}" data-confirm="{{ $confirm }}">
    <li data-rule="len" class="text-muted"><i class="bi bi-circle me-1"></i> 8 to 16 characters</li>
    <li data-rule="upper" class="text-muted"><i class="bi bi-circle me-1"></i> At least 1 uppercase letter (A-Z)</li>
    <li data-rule="lower" class="text-muted"><i class="bi bi-circle me-1"></i> At least 1 lowercase letter (a-z)</li>
    <li data-rule="num" class="text-muted"><i class="bi bi-circle me-1"></i> At least 1 number (0-9)</li>
    <li data-rule="sym" class="text-muted"><i class="bi bi-circle me-1"></i> At least 1 special character (!@#$...)</li>
    @if ($confirm)
        <li data-rule="match" class="text-muted"><i class="bi bi-circle me-1"></i> Passwords match</li>
    @endif
</ul>
