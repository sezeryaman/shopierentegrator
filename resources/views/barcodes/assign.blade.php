@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Barkod Ata</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <strong>Ürün:</strong> {{ $title }} <br>
                        <strong>Shopier ID:</strong> {{ $product_id }}
                        @if($product_type === 'variant' && !empty($variation_id))
                            <br><strong>Varyant ID:</strong> {{ $variation_id }}
                        @endif
                    </div>

                    <form action="{{ route('barcodes.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product_id }}">
                        <input type="hidden" name="product_type" value="{{ $product_type }}">
                        @if($product_type === 'variant')
                            <input type="hidden" name="variation_id" value="{{ $variation_id }}">
                        @endif

                        <div class="mb-3">
                            <label for="barcode" class="form-label">Barkod</label>
                            <input type="text" name="barcode" id="barcode" class="form-control" value="{{ old('barcode', $autoBarcode ?? '') }}" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label for="supplier_id" class="form-label">Tedarikçi</label>
                            <select name="supplier_id" id="supplier_id" class="form-select">
                                <option value="">Tedarikçi Seçin</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="d-flex justify-content-end">
                            <a href="{{ route('products.index') }}" class="btn btn-secondary me-2">İptal</a>
                            <button type="submit" class="btn btn-primary">Barkodu Kaydet</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 