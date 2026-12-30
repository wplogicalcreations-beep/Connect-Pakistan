{{-- Lead fields shared by the add and edit action item forms. $prefix keeps the ids unique. --}}
<div class="col-md-6 mb-3">
    <div class="form-check mt-3">
        <input type="hidden" name="is_lead" value="0">
        <input type="checkbox" class="form-check-input" id="{{ $prefix }}is_lead" name="is_lead" value="1"
               autocomplete="off" onchange="toggleLeadDescription('{{ $prefix }}')">
        <label class="form-check-label" for="{{ $prefix }}is_lead">Is Lead</label>
    </div>
</div>
<div class="col-md-6 mb-3" id="{{ $prefix }}lead_description_wrapper" style="display: none;">
    <div class="form-floating">
        <textarea class="form-control" id="{{ $prefix }}lead_description" name="lead_description"
                  placeholder="Lead Description" style="height: 100px;"></textarea>
        <label for="{{ $prefix }}lead_description">Lead Description</label>
    </div>
</div>
