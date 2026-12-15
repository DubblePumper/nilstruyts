<details class="remove">
    <summary>{{ $item }} verwijderen</summary>
    <form action="{{ $action }}" method="post">
        @csrf
        @method('DELETE')
        <p>Deze actie kan je niet ongedaan maken.</p>
        <button class="button danger mt-3">Definitief verwijderen</button>
    </form>
</details>
