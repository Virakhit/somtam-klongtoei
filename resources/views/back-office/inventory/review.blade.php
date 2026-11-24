<section class="inventory-review" id="inventory-review" aria-labelledby="inventory-review-title" data-inventory-review hidden>
    <h2 id="inventory-review-title" tabindex="-1">ทวนก่อนบันทึก</h2>
    <dl class="inventory-review-values" data-review-values></dl>
    <p class="inventory-note" data-review-message>{{ $reviewMessage ?? '' }}</p>
    <div class="inventory-form-actions">
        <button class="inventory-button inventory-button--primary" type="submit" data-review-confirm>{{ $saveLabel }}</button>
        <button class="inventory-button" type="button" data-review-edit>กลับไปแก้ไข</button>
    </div>
</section>
