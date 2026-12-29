    <form id="editCategoryForm" action="{{ route('admin.serviceCategory.update',$id) }}" enctype="multipart/form-data" method="POST"
        data-check-name="{{ route('admin.serviceCategory.check-name',$id) }}">
        @csrf

        <div class="modal-header bg-dark text-white" >
            <h5 class="modal-title">
                <i class="bi bi-pencil-square me-2"></i> Edit Category
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body p-4">

            <!-- Category Name -->
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Category Name <span class="text-danger">*</span>
                </label>
                <input type="text" name="category_name" class="form-control"
                    value="{{ $category->category_name }}" id="category_name"
                    placeholder="Enter category name" maxlength="50" required>
                <small class="text-muted">Choose a clear, descriptive name for your category</small>
            </div>

            <!-- Parent Category -->
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Parent Category <span class="text-muted">(Optional)</span>
                </label>
                <select name="parent_id" id="parent_id" class="form-select">
                    <option value="">Select Parent Category</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" {{ $category->parent_id == $c->id ? 'selected' : '' }}>
                            {{ $c->category_name }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">Leave empty to make it a main category, or select a parent to make it a subcategory</small>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    Order No.
                </label>

                <input type="number" name="order_number" class="form-control" id="order_number" placeholder="Add order number" min="0" max="100" value="{{ $category->order_number }}">
                 <small class="text-muted">Determines the display order of categories. Higher numbers appear last.</small>
            </div>

            <!-- Category Icon (Only shows when NO parent is selected) -->
            <div class="mb-0 icon-wrapper" @if($category->parent_id) style="display: none;" @endif>
                <label class="form-label fw-semibold" >
                    Category Icon
                </label>


                <input type="file" name="icon" id="icon" class="   form-control h-auto" accept="image/*">
    {{--
                <div class="d-flex align-items-center gap-3">
                    <label for="icon" class="btn btn-outline-primary btn-lg" style="cursor: pointer; border: 2px dashed #667eea; border-radius: 8px; padding: 12px 24px;">
                        <i class="bi bi-cloud-upload me-2"></i> Change Icon
                    </label>
                    <input type="file" name="icon" id="icon" class="d-none" accept="image/*">
                    <span id="file-name" class="text-muted">{{ $category->icon ? 'Current icon set' : 'No file chosen' }}</span>
                </div> --}}

                <small class="text-muted d-block mt-2">
                    <i class="bi bi-info-circle me-1"></i> Recommended: 150 × 150 pixels with transparent background (PNG, JPG, JPEG, SVG)
                </small>

                <!-- Preview -->
                <div id="iconPreview" class="mt-3" {{ $category->icon ? '' : 'style="display: none;"' }}>
                <div class="d-flex flex-column gap-0">
                    <label class="form-label fw-semibold">Current/Preview Icon:</label>
                    <div class="bg-light rounded" style="display: inline-block;">
                        <img id="previewImage"
                            src="{{ asset($category->icon ?? 'assets/images/logo.png') }}"
                            alt="Icon Preview"
                            style="max-width: 150px; max-height: 150px; border: 2px solid #e0e7ff; padding: 8px; border-radius: 8px; background: white;">
                    </div>
                    </div>
                </div>
            </div>

        </div>

        <div class="modal-footer">
            <button type="submit" class="btn btn-secondary">
                <i class="bi bi-check2-circle me-2"></i> Update Category
            </button>
            <button type="button" class="btn px-4" data-bs-dismiss="modal">
                <i class="bi bi-x-circle me-2"></i> Cancel
            </button>
        </div>

    </form>

    <script>
    $(document).ready(function() {
        // Show file name when selected
        $('#icon').on('change', function() {
            const fileName = $(this).val().split('\\').pop();
            $('#file-name').text(fileName || 'No file chosen');
        });
    });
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
