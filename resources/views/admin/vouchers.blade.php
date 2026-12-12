@extends('layouts.site', ['title' => 'Vouchers', 'noindex' => true])

@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $date = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Asia/Jakarta')->format('j M Y') : '';
@endphp

@section('content')
<section class="wrap admin" aria-labelledby="admin-title">
    <div class="admin__top">
        <div>
            <p class="eyebrow">Admin</p>
            <h1 class="disp admin__title" id="admin-title">Vouchers</h1>
            @include('admin.tabs', ['current' => 'vouchers'])
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="pill pill--ghost">Sign out</button>
        </form>
    </div>

    <p class="admin__note">Vouchers bought on the <a href="{{ route('vouchers') }}" target="_blank" rel="noopener">vouchers page</a>. Only paid ones are listed. If a buyer lost their code, you can send it to the email they bought it with.</p>

    @if(count($vouchers) === 0)
        <p class="admin__empty">No vouchers sold yet.</p>
    @else
        <div class="admin__table-wrap">
            <table class="admin__table">
                <thead>
                    <tr><th>Code</th><th>Buyer</th><th>Worth / paid</th><th>Usable</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach($vouchers as $voucher)
                        @php
                            $expired = $voucher['status'] === 'active' && now()->gte(\Illuminate\Support\Carbon::parse($voucher['expires_at']));
                            $status = $expired ? 'expired' : $voucher['status'];
                            $usedOn = $invoices[$voucher['redeemed_invoice'] ?? ''] ?? null;
                        @endphp
                        <tr>
                            <td><code>{{ $voucher['code'] }}</code><br><small>Bought {{ $date($voucher['paid_at'] ?? null) }}</small></td>
                            <td>{{ $voucher['buyer_name'] }}<br><small>{{ $voucher['buyer_email'] }}</small></td>
                            <td>{{ $rp($voucher['value']) }}<br><small>paid {{ $rp($voucher['price']) }}</small></td>
                            <td>{{ $date($voucher['usable_from'] ?? null) }} to {{ $date($voucher['expires_at'] ?? null) }}</td>
                            <td>
                                <span class="badge badge--{{ $status === 'active' ? 'unpaid' : ($status === 'redeemed' ? 'paid' : 'cancelled') }}">{{ ['active' => 'Unused', 'redeemed' => 'Used', 'expired' => 'Expired'][$status] ?? $status }}</span>
                                @if($usedOn)<br><small>on <a href="{{ route('invoice.show', $usedOn['code']) }}" target="_blank" rel="noopener">{{ $usedOn['number'] }}</a></small>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
