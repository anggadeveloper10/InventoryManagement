<div class="line">
    <label>Barang
        <select name="lines[{{ $n }}][item_id]" class="item" required>
            <option value="">Pilih barang</option>
            @foreach ($items as $i)<option value="{{ $i['id'] }}" data-unit="{{ $i['unit'] }}" @selected(($row['item_id'] ?? '') == $i['id'])>{{ $i['name'] }} ({{ $i['sku'] }})</option>@endforeach
        </select>
    </label>
    <label><span>Jumlah <span class="unit"></span></span>
        <input type="number" name="lines[{{ $n }}][qty]" class="qty" value="{{ $row['qty'] ?? '' }}" min="0.001" step="0.001" required inputmode="decimal">
    </label>
    @if ($withPrice ?? false)
        <label>Harga per satuan (Rp) <input type="number" name="lines[{{ $n }}][price]" value="{{ $row['price'] ?? '' }}" min="0" step="0.01" inputmode="decimal"></label>
    @endif
    <button type="button" class="linklike remove-line">Hapus baris</button>
    <small class="hint" aria-live="polite"></small>
</div>
