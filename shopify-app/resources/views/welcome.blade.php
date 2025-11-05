@extends('shopify-app::layouts.default')

@section('content')
    <ui-title-bar title="Products"></ui-title-bar>

    <div style="padding: 20px;">
        @if(count($products) > 0)
            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                <thead>
                    <tr style="background-color: #f6f6f7; border-bottom: 2px solid #e1e3e5;">
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Product Title</th>
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Status</th>
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Inventory</th>
                        <th style="padding: 12px; text-align: left; font-weight: 600;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $product)
                        <tr style="border-bottom: 1px solid #e1e3e5;">
                            <td style="padding: 12px;">{{ $product['title'] }}</td>
                            <td style="padding: 12px;">
                                <span style="
                                    padding: 4px 8px;
                                    border-radius: 4px;
                                    font-size: 12px;
                                    font-weight: 500;
                                    background-color: {{ $product['status'] === 'ACTIVE' ? '#e3fcef' : '#fef3e3' }};
                                    color: {{ $product['status'] === 'ACTIVE' ? '#006f52' : '#8c4a00' }};
                                ">
                                    {{ $product['status'] }}
                                </span>
                            </td>
                            <td style="padding: 12px;">{{ $product['variantsCount'] }}</td>
                            <td style="padding: 12px;">
                                <a href="/product-cost-editor/{{ urlencode($product['id']) }}" 
                                   style="color: #008060; text-decoration: none; font-weight: 500;">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 20px; display: flex; gap: 10px;">
                @if($after)
                    <a href="/?after=" style="
                        padding: 8px 16px;
                        background-color: #f6f6f7;
                        color: #202223;
                        text-decoration: none;
                        border-radius: 6px;
                        border: 1px solid #e1e3e5;
                        font-weight: 500;
                    ">Previous</a>
                @else
                    <span style="
                        padding: 8px 16px;
                        background-color: #f6f6f7;
                        color: #9ca3af;
                        border-radius: 6px;
                        border: 1px solid #e1e3e5;
                        cursor: not-allowed;
                    ">Previous</span>
                @endif

                @if(isset($pageInfo['hasNextPage']) && $pageInfo['hasNextPage'])
                    <a href="/?after={{ urlencode($pageInfo['endCursor'] ?? '') }}" style="
                        padding: 8px 16px;
                        background-color: #008060;
                        color: white;
                        text-decoration: none;
                        border-radius: 6px;
                        font-weight: 500;
                    ">Next</a>
                @else
                    <span style="
                        padding: 8px 16px;
                        background-color: #f6f6f7;
                        color: #9ca3af;
                        border-radius: 6px;
                        border: 1px solid #e1e3e5;
                        cursor: not-allowed;
                    ">Next</span>
                @endif
            </div>
        @else
            <p style="margin-top: 20px; color: #6d7175;">No products found.</p>
        @endif
    </div>
@endsection