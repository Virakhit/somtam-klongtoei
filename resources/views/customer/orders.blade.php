@extends('customer.layout', ['title' => 'ออเดอร์ของฉัน'])

@section('content')
    <a href="{{ route('customer.profile') }}">กลับหน้าบัญชี</a>
    @if ($errors->any())
        <ul role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    @forelse ($orders as $order)
        <section>
            <h2>ออเดอร์ #{{ $order->id }}</h2>
            @if ($order->tableSession->closed_at === null)
                <p>เขียนรีวิวได้หลังปิดรอบโต๊ะ</p>
            @endif
            @foreach ($order->items as $item)
                <h3>{{ $item->menu_item_name }} × {{ $item->quantity }}</h3>
                @if ($item->review)
                    <p>คะแนนของคุณ {{ $item->review->rating }}/5</p>
                    @if ($item->review->comment)
                        <p>{{ $item->review->comment }}</p>
                    @endif
                @elseif ($order->tableSession->closed_at !== null)
                    <form class="sign-in__form" method="post" action="{{ route('customer.reviews.store', [$order, $item]) }}">
                        @csrf
                        <label for="rating-{{ $item->id }}">คะแนน {{ $item->menu_item_name }}</label>
                        <select id="rating-{{ $item->id }}" name="rating" required>
                            <option value="">เลือกคะแนน</option>
                            @foreach (range(1, 5) as $score)
                                <option value="{{ $score }}">{{ $score }} / 5</option>
                            @endforeach
                        </select>
                        <label for="comment-{{ $item->id }}">ความคิดเห็น (ถ้ามี)</label>
                        <textarea id="comment-{{ $item->id }}" name="comment" rows="3" maxlength="2000"></textarea>
                        <button class="sign-in__submit" type="submit">ส่งรีวิว</button>
                    </form>
                @endif
            @endforeach
        </section>
    @empty
        <p>ยังไม่มีออเดอร์ที่ผูกกับบัญชีนี้</p>
    @endforelse
    {{ $orders->links() }}
@endsection
