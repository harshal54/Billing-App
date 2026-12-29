<form id="addServiceForm" action="{{ route('admin.serviceManagement.update',$id) }}"  enctype="multipart/form-data" method="POST" data-check-name="{{ route('admin.serviceManagement.check-name',$id) }}">
    @csrf

    <div class="modal-header bg-dark text-white" style="border-radius: 15px 15px 0 0;">
        <h5 class="modal-title">
            <i class="bi bi-folder-plus me-2"></i> Edit Service
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body">

        <div class="row">

            <div class="col-md-12 mb-3">
                <label class="form-label fw-semibold">Service Category <span class="text-danger">*</span></label>
                <select name="category_id" id="category_id" class="form-select form-select-lg">
                    <option value=""> Select Category </option>
                      @foreach ($category as $id => $name)
                        <option value="{{ $id }}" {{ $service->categoryMap && $service->categoryMap->category_id == $id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Service Name <span class="text-danger">*</span></label>
                <input type="text" name="service_name" class="form-control form-control-lg" id="service_name" value="{{$service->service_name}}"
                    placeholder="Enter service name" required maxlength="200">
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Service Code <span class="text-danger">*</span></label>
                <input type="text" name="service_code" class="form-control form-control-lg" id="service_code" value="{{$service->service_code}}"
                    placeholder="Enter service codes separated by commas." required maxlength="50">
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">MBS Price ($) <span class="text-danger">*</span></label>
                <input type="number" name="mbs_price" class="form-control form-control-lg" id="mbs_price" value="{{$service->mbs_price}}"
                    placeholder="Enter MBS Price" required>
            </div>


            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">
                    Order No.
                </label>

                <input type="number" name="order_number" class="form-control" id="order_number" placeholder="Add order number" min="0" max="100" value="{{ $service->order_number }}">
                <small class="text-muted">Determines the display order of services. Higher numbers appear last.</small>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
            <textarea name="description" class="form-control form-control-lg" id="description" rows="4" style="height:auto"
                placeholder="Enter description" required maxlength="5000">{{$service->description}}</textarea>
        </div>

        <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Information</label>
                <textarea name="suggestion" class="form-control form-control-lg" id="suggestion" rows="4" style="height:auto"
                    placeholder="Enter information" maxlength="500">{{$service->suggestion}}</textarea>
        </div>

        <div class="row">
           @php
                $excludedItems = is_array($service->excluded_items)
                    ? $service->excluded_items
                    : (!empty($service->excluded_items) ? explode(',', $service->excluded_items) : []);

                $suggestedItems = is_array($service->suggested_items)
                    ? $service->suggested_items
                    : (!empty($service->suggested_items) ? explode(',', $service->suggested_items) : []);
            @endphp


            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Excluded Items</label>
                <div style="overflow-x: auto; overflow-y: auto; height: 220px; border: 1px solid #dee2e6; border-radius: 0.375rem;">
                    <select name="excluded_items[]" id="excluded_items" class="form-select form-select-lg" multiple style="height: 106px; border: none; white-space: nowrap; overflow: visible;">
                        @foreach ($services as $id => $name)
                            <option value="{{ $id }}" {{ in_array($id, $excludedItems) ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label fw-semibold">Suggested Items</label>
                <div style="overflow-x: auto; overflow-y: auto; height: 220px; border: 1px solid #dee2e6; border-radius: 0.375rem;">
                    <select name="suggested_items[]" id="suggested_items" class="form-select form-select-lg" multiple style="height: 106px; border: none; white-space: nowrap; overflow: visible;">
                        @foreach ($services as $id => $name)
                            <option value="{{ $id }}" {{ in_array($id, $suggestedItems) ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            {{-- <small class="form-text text-muted">Use <kbd>Ctrl</kbd> + Click (Windows) or <kbd>Cmd</kbd> + Click (Mac) to select multiple options.</small> --}}
        </div>

    </div>

    <div class="modal-footer">
        <button type="submit" class="btn px-4">
            <i class="bi bi-check2-circle"></i> Submit
        </button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Cancel
        </button>
    </div>

</form>
<script>
$('#order_number').on('input', function () {
    let value = parseInt($(this).val());

    if (value > 100) {
        $(this).val(100);
    }
    if (value < 1) {
        $(this).val(1);
    }
});
</script>
