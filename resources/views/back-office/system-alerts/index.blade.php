<x-back-office-workspace title="แจ้งเตือนข้อผิดพลาดของระบบ">
    <section class="workspace-panel" aria-labelledby="system-alerts-heading">
        <header class="workspace-panel__header">
            <h1 id="system-alerts-heading">แจ้งเตือนข้อผิดพลาดของระบบ</h1>
        </header>
        @if ($alerts === null)
            <p class="workspace-empty">อ่านรายการแจ้งเตือนไม่ได้ในขณะนี้</p>
        @elseif ($alerts->isEmpty())
            <p class="workspace-empty">ยังไม่มีข้อผิดพลาดของระบบ</p>
        @else
            <table class="workspace-records">
                <thead><tr><th scope="col">หมวดปัญหา</th><th scope="col">พบล่าสุด (เวลาไทย)</th></tr></thead>
                <tbody>
                    @foreach ($alerts as $alert)
                        <tr><td>{{ $alert['category'] }}</td><td>{{ $alert['occurred_at'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</x-back-office-workspace>
