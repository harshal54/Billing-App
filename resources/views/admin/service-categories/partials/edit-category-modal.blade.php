
<form id="addCategoryForm" action="{{ route('admin.serviceCategory.update',$id) }}"  enctype="multipart/form-data" method="POST" data-check-name="{{ route('admin.serviceCategory.check-name',$id) }}">
    @csrf

    <div class="modal-header bg-dark text-white" style="border-radius: 15px 15px 0 0;">
        <h5 class="modal-title">
            <i class="bi bi-folder-plus me-2"></i> Add Category
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
    </div>

    <div class="modal-body">

        <div class="mb-3">
            <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
            <input type="text" name="category_name" class="form-control form-control-lg" value="{{$category->category_name}}" id="category_name"
                    placeholder="Enter category name" required>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Parent Category</label>
            <select name="parent_id" id="parent_id" class="form-select form-select-lg">
                <option value=""> Select Parent Category </option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" {{ $category->parent_id == $c->id ? 'selected' : '' }}>{{ $c->category_name }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3 icon-wrapper">
            <label class="form-label fw-semibold">Category Icon</label>
            <input type="file" name="icon" id="icon" class="form-control form-control-lg" accept="image/*"  style="height: 0px">

            <small class="text-muted fst-italic d-block mt-1">
                Recommended size: 150 × 150 pixels with a transparent background.
            </small>

            <!-- Preview -->

            <div id="iconPreview" class="mt-3" {{ $category->icon ? '' : 'style="display: none;"' }}>
                <label class="form-label">Current/Preview Icon:</label>
                <div>
                    <img id="previewImage" src="{{ asset($category->icon) }}" alt="Icon Preview" 
                            style="max-width: 150px; max-height: 150px; border: 1px solid #ddd; padding: 5px; border-radius: 5px;">
                </div>
            </div>

            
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