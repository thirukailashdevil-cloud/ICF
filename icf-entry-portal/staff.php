<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_role('staff');
$flash = get_flash();
render_header('Staff Data Entry');
?>
<?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<section class="form-card">
    <div class="form-title">
        <h2>ICF Entry Details</h2>
        <p class="section-intro">Enter the visitor information and attach the available documents.</p>
    </div>
    <form method="post" action="save_entry.php" enctype="multipart/form-data" id="entry-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-grid">
            <div class="field">
                <label for="visitor_name">Name <span class="required-mark">*</span></label>
                <input id="visitor_name" name="visitor_name" type="text" maxlength="120" required placeholder="Enter visitor full name">
            </div>
            <div class="field">
                <label for="phone_number">Phone No <span class="required-mark">*</span></label>
                <input id="phone_number" name="phone_number" type="tel" maxlength="20" required placeholder="Enter phone number" inputmode="tel">
            </div>
            <div class="field">
                <label for="destination_unit">To Where <span class="required-mark">*</span></label>
                <select id="destination_unit" name="destination_unit" required>
                    <option value="">Select Unit (LHB / SHL / FUR)</option>
                    <option value="LHB">LHB</option>
                    <option value="SHL">SHL</option>
                    <option value="FUR">FUR</option>
                </select>
            </div>
            <div class="field">
                <label for="place">Place <span class="required-mark">*</span></label>
                <input id="place" name="place" type="text" maxlength="160" required placeholder="Enter place / location">
            </div>
            <div class="field field-full">
                <label for="purpose_of_visit">Purpose of Visit <span class="required-mark">*</span></label>
                <textarea id="purpose_of_visit" name="purpose_of_visit" maxlength="500" rows="3" required placeholder="Enter purpose of visit"></textarea>
            </div>
        </div>

        <div class="section-divider"></div>
        <div class="subsection-heading">
            <div>
                <h3>Attachments</h3>
                <p>Upload the available documents. Each file is optional; PDF, JPG, JPEG, or PNG only (maximum 5 MB per file).</p>
            </div>
        </div>
        <div class="attachment-grid">
            <div class="field upload-field"><label for="aadhaar">Aadhaar Card</label><input id="aadhaar" name="aadhaar" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
            <div class="field upload-field"><label for="pan">PAN Card</label><input id="pan" name="pan" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
            <div class="field upload-field"><label for="ration_card">Ration Card</label><input id="ration_card" name="ration_card" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
            <div class="field upload-field"><label for="driving_licence">Driving Licence</label><input id="driving_licence" name="driving_licence" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
            <div class="field upload-field"><label for="employee_id">Employee ID</label><input id="employee_id" name="employee_id" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
            <div class="field upload-field"><label for="other">Other Document</label><input id="other" name="other" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"></div>
        </div>
        <div class="field field-full other-details-field">
            <label for="other_details">Other Details</label>
            <textarea id="other_details" name="other_details" maxlength="2000" rows="3" placeholder="Enter any additional details (optional)"></textarea>
        </div>
        <div class="form-actions">
            <button class="btn btn-secondary" type="reset">Reset</button>
            <button class="btn btn-primary" type="submit">Save Entry</button>
        </div>
    </form>
</section>
<?php render_footer(); ?>
