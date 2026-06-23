<?php
declare(strict_types=1);

class FormRenderer
{
    private Database $db;

    // Status grid options
    private const STATUS_OPTIONS = [
        'PASSED', 'WARNING', 'FAILED',
        'BOTTLENECK', 'HIGH WASTE', 'MODERATE', 'PARTIAL', 'IDEA'
    ];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Render all form fields for a given form_id.
     * Optionally pre-populate with $existingData keyed by field_id.
     *
     * @param int   $formId
     * @param array $existingData  ['field_id' => ['text_response'=>..., 'selected_status'=>..., 'findings_notes'=>...]]
     */
    public function render(int $formId, array $existingData = []): string
    {
        $fields = $this->db->prepareAndExecute(
            'SELECT * FROM form_fields WHERE form_id = ? ORDER BY field_order ASC, id ASC',
            [$formId]
        )->fetchAll();

        if (empty($fields)) {
            return '<p class="text-gray-400 italic">No fields configured for this form yet.</p>';
        }

        $html = '';
        $currentSection = null;

        foreach ($fields as $field) {
            // Section header
            if ($field['section_name'] !== $currentSection) {
                if ($currentSection !== null) {
                    $html .= '</div>'; // close previous section
                }
                $currentSection = $field['section_name'];
                $sectionLabel = htmlspecialchars($currentSection ?: 'General', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <div class="form-section mb-8">
                    <h3 class="text-sm font-semibold uppercase tracking-widest text-teal-400 border-b border-slate-700 pb-2 mb-4">{$sectionLabel}</h3>
                HTML;
            }

            $existing = $existingData[$field['id']] ?? [];
            $html .= $this->renderField($field, $existing);
        }

        if ($currentSection !== null) {
            $html .= '</div>'; // close last section
        }

        return $html;
    }

    private function renderField(array $field, array $existing): string
    {
        $fid      = (int)$field['id'];
        $required = $field['is_required'] ? 'required' : '';
        $reqStar  = $field['is_required'] ? '<span class="text-red-400 ml-1">*</span>' : '';
        $question = htmlspecialchars($field['checkpoint_question'], ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
        <div class="field-row mb-6" data-field-id="{$fid}">
            <label class="block text-sm font-medium text-slate-300 mb-1">{$question}{$reqStar}</label>
        HTML;

        switch ($field['input_type']) {
            case 'textarea':
                $val  = htmlspecialchars($existing['text_response'] ?? '', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <textarea
                    name="fields[{$fid}][text_response]"
                    rows="3"
                    {$required}
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent resize-y"
                >{$val}</textarea>
                HTML;
                break;

            case 'number':
                $val  = htmlspecialchars($existing['text_response'] ?? '', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <input type="number"
                    name="fields[{$fid}][text_response]"
                    value="{$val}"
                    {$required}
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                HTML;
                break;

            case 'date':
                $val  = htmlspecialchars($existing['text_response'] ?? '', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <input type="date"
                    name="fields[{$fid}][text_response]"
                    value="{$val}"
                    {$required}
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                HTML;
                break;

            case 'datetime-local':
                $val  = htmlspecialchars($existing['text_response'] ?? '', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <input type="datetime-local"
                    name="fields[{$fid}][text_response]"
                    value="{$val}"
                    {$required}
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                HTML;
                break;

            case 'email':
                $val  = htmlspecialchars($existing['text_response'] ?? '', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <input type="email"
                    name="fields[{$fid}][text_response]"
                    value="{$val}"
                    {$required}
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                HTML;
                break;

            case 'select':
                $options    = json_decode($field['options_json'] ?? '[]', true) ?: [];
                $selectedVal = $existing['text_response'] ?? '';
                $html .= '<select name="fields[' . $fid . '][text_response]" ' . $required . '
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">';
                $html .= '<option value="">— Select —</option>';
                foreach ($options as $opt) {
                    $optE  = htmlspecialchars($opt, ENT_QUOTES, 'UTF-8');
                    $sel   = ($selectedVal === $opt) ? 'selected' : '';
                    $html .= "<option value=\"{$optE}\" {$sel}>{$optE}</option>";
                }
                $html .= '</select>';
                break;

            case 'radio':
                $options     = json_decode($field['options_json'] ?? '[]', true) ?: [];
                $selectedVal = $existing['text_response'] ?? '';
                $html .= '<div class="flex flex-wrap gap-4 mt-1">';
                foreach ($options as $opt) {
                    $optE  = htmlspecialchars($opt, ENT_QUOTES, 'UTF-8');
                    $chk   = ($selectedVal === $opt) ? 'checked' : '';
                    $html .= <<<HTML
                    <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="radio" name="fields[{$fid}][text_response]" value="{$optE}" {$chk} {$required}
                            class="accent-teal-500">
                        {$optE}
                    </label>
                    HTML;
                }
                $html .= '</div>';
                break;

            case 'checkbox':
                $options  = json_decode($field['options_json'] ?? '[]', true) ?: [];
                $selected = json_decode($existing['text_response'] ?? '[]', true) ?: [];
                $html .= '<div class="flex flex-wrap gap-4 mt-1">';
                foreach ($options as $opt) {
                    $optE = htmlspecialchars($opt, ENT_QUOTES, 'UTF-8');
                    $chk  = in_array($opt, $selected) ? 'checked' : '';
                    $html .= <<<HTML
                    <label class="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="checkbox" name="fields[{$fid}][checkbox][]" value="{$optE}" {$chk}
                            class="accent-teal-500">
                        {$optE}
                    </label>
                    HTML;
                }
                $html .= '</div>';
                break;

            case 'status_grid':
                $currentStatus = htmlspecialchars($existing['selected_status'] ?? '', ENT_QUOTES, 'UTF-8');
                $currentNotes  = htmlspecialchars($existing['findings_notes'] ?? '', ENT_QUOTES, 'UTF-8');

                $html .= '<div class="grid grid-cols-1 md:grid-cols-2 gap-3">';

                // Status dropdown
                $html .= '<div>';
                $html .= '<label class="text-xs text-slate-500 mb-1 block">Status</label>';
                $html .= '<select name="fields[' . $fid . '][selected_status]"
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 status-select">';
                $html .= '<option value="">— Evaluate —</option>';
                foreach (self::STATUS_OPTIONS as $status) {
                    $sel     = ($currentStatus === $status) ? 'selected' : '';
                    $statusE = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
                    $html .= "<option value=\"{$statusE}\" {$sel}>{$statusE}</option>";
                }
                $html .= '</select></div>';

                // Notes textarea
                $html .= '<div>';
                $html .= '<label class="text-xs text-slate-500 mb-1 block">Findings / Notes</label>';
                $html .= '<textarea name="fields[' . $fid . '][findings_notes]" rows="2"
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 resize-none">'
                    . $currentNotes . '</textarea>';
                $html .= '</div>';

                $html .= '</div>';
                break;

            default: // 'text'
                $val  = htmlspecialchars($existing['text_response'] ?? '', ENT_QUOTES, 'UTF-8');
                $html .= <<<HTML
                <input type="text"
                    name="fields[{$fid}][text_response]"
                    value="{$val}"
                    {$required}
                    class="w-full rounded-lg bg-slate-800 border border-slate-600 text-slate-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                HTML;
                break;
        }

        $html .= '</div>'; // close field-row
        return $html;
    }

    /**
     * Get form metadata.
     */
    public function getFormMeta(int $formId): ?array
    {
        return $this->db->prepareAndExecute(
            'SELECT f.*, c.name AS category_name FROM forms f
             LEFT JOIN categories c ON c.id = f.category_id
             WHERE f.id = ? LIMIT 1',
            [$formId]
        )->fetch() ?: null;
    }
}