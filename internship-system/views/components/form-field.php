<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
extract($__component->defaults([
    'name', 'label', 'type' => 'text', 'value' => '', 'options' => null,
    'required' => false, 'maxlength' => null, 'minlength' => null,
    'pattern' => null, 'inputmode' => null, 'conditionalRequired' => false,
    'step' => null, 'min' => null, 'max' => null, 'accept' => 'application/pdf',
    'dateRule' => null, 'startField' => null, 'startValue' => null, 'preservedDate' => null,
    'hint' => null, 'personName' => false, 'showHint' => true, 'bounded' => false, 'useOld' => true,
], get_defined_vars()), EXTR_SKIP);
if ($dateRule === 'tomorrow' || $dateRule === 'future-date') {
    $min = now('Asia/Kuala_Lumpur')->addDay()->toDateString();
    if ($dateRule === 'future-date' && $preservedDate && $preservedDate < $min) {
        $min = $preservedDate;
    }
} elseif ($dateRule === 'today') {
    $min = \App\Support\RecruitmentDates::minimumDate($preservedDate);
} elseif ($dateRule === 'future' || $dateRule === 'after-time') {
    $min = \App\Support\RecruitmentDates::futureMinimum();
}
if ($startField && in_array($dateRule, ['after-date', 'after-day', 'after-time'], true)) {
    $start = old($startField, $startValue);
    if (is_string($start) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}(T[0-9]{2}:[0-9]{2})?\z/', $start)) {
        if ($dateRule === 'after-date' || $dateRule === 'after-day') {
            $min = $dateRule === 'after-day' ? (new \DateTimeImmutable($start))->modify('+1 day')->format('Y-m-d') : $start;
        } else {
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $start);
            if ($parsed && $parsed->format('Y-m-d\TH:i') === $start) {
                $min = max($min, $parsed->modify('+1 minute')->format('Y-m-d\TH:i'));
            }
        }
    }
}
$personName = $personName || ($name === 'name' && $label === 'Full name');
if ($personName) {
    $pattern = '[^\p{N}]+';
    $hint ??= 'Enter your full name without numbers.';
} elseif ($pattern === \App\Support\PhoneNumber::HTML_PATTERN || $type === 'tel') {
    $pattern ??= \App\Support\PhoneNumber::HTML_PATTERN;
    $minlength ??= 10;
    $maxlength ??= 11;
    $inputmode ??= 'numeric';
    $hint ??= 'Use 10 or 11 digits starting with 0, for example 0123456789. No spaces, symbols or country code.';
} elseif ($name === 'student_id') {
    $hint ??= 'Use exactly 7 digits, for example 2600001.';
} elseif ($name === 'registration_number') {
    $hint ??= 'Use exactly 12 digits. Keep any leading zeroes; do not include spaces or symbols.';
} elseif ($name === 'cgpa') {
    $hint ??= 'Use 2.00 to 4.00, with up to two decimal places.';
} elseif ($type === 'email') {
    $hint ??= $label === 'Student email' ? 'Use your name@student.tarc.edu.my student email address.' : 'Use a complete email address, for example name@example.com.';
} elseif ($type === 'url') {
    $hint ??= 'Start with https:// or http://, for example https://example.com.';
}
?>
<?php $fieldId = $name.'-'.\Illuminate\Support\Str::random(8); ?>
<div class="workflow-field">
    <label for="<?php echo e($fieldId); ?>"><?php echo e($label); ?> <?php if ($required || $conditionalRequired): ?><?php echo $__viewRenderer->component('required-mark', [], ''); ?><?php endif; ?></label>
    <?php if ($options !== null): ?>
        <select id="<?php echo e($fieldId); ?>" name="<?php echo e($name); ?>" <?php if ($bounded): ?> data-bounded-native <?php endif; ?> <?php echo ($required) ? ' required' : ''; ?> <?php if ($errors->has($name)): ?> aria-invalid="true" <?php endif; ?>>
            <?php foreach ($options as $key => $text): ?>
                <?php $selectedValue = $useOld ? old($name, $value) : $value; ?>
                <option value="<?php echo e($key); ?>" <?php echo (is_scalar($selectedValue) && (string) $selectedValue === (string) $key) ? ' selected' : ''; ?>><?php echo e($text); ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'textarea'): ?>
        <textarea id="<?php echo e($fieldId); ?>" name="<?php echo e($name); ?>" rows="5" <?php echo ($required) ? ' required' : ''; ?>
            <?php if ($maxlength): ?> maxlength="<?php echo e($maxlength); ?>" <?php endif; ?>
            <?php if ($errors->has($name)): ?> aria-invalid="true" <?php endif; ?>
        ><?php echo e(is_string(old($name, $value)) ? old($name, $value) : ''); ?></textarea>
    <?php else: ?>
        <input id="<?php echo e($fieldId); ?>" name="<?php echo e($name); ?>" type="<?php echo e($type); ?>" <?php echo ($required) ? ' required' : ''; ?>
            <?php if ($personName): ?> data-person-name <?php endif; ?>
            <?php if ($hint): ?> title="<?php echo e($hint); ?>" <?php endif; ?>
            <?php if ($hint && $showHint): ?> aria-describedby="<?php echo e($fieldId); ?>-help" <?php endif; ?>
            <?php if ($dateRule): ?> data-date-rule="<?php echo e($dateRule); ?>" <?php endif; ?>
            <?php if ($startField): ?> data-date-start="<?php echo e($startField); ?>" <?php endif; ?>
            <?php if ($preservedDate): ?> data-date-preserved="<?php echo e($preservedDate); ?>" <?php endif; ?>
            <?php if ($step !== null): ?> step="<?php echo e($step); ?>" <?php endif; ?>
            <?php if ($min !== null): ?> min="<?php echo e($min); ?>" <?php endif; ?>
            <?php if ($max !== null): ?> max="<?php echo e($max); ?>" <?php endif; ?>
            <?php if ($type !== 'file'): ?> value="<?php echo e(is_string(old($name, $value)) || is_numeric(old($name, $value)) ? old($name, $value) : ''); ?>" <?php endif; ?>
            <?php if ($type === 'file'): ?> accept="<?php echo e($accept); ?>" <?php endif; ?>
            <?php if ($maxlength): ?> maxlength="<?php echo e($maxlength); ?>" <?php endif; ?>
            <?php if ($minlength): ?> minlength="<?php echo e($minlength); ?>" <?php endif; ?>
            <?php if ($pattern): ?> pattern="<?php echo e($pattern); ?>" <?php endif; ?>
            <?php if ($inputmode): ?> inputmode="<?php echo e($inputmode); ?>" <?php endif; ?>
            <?php if ($errors->has($name)): ?> aria-invalid="true" <?php endif; ?>
        >
    <?php endif; ?>
    <?php if ($hint && $showHint): ?><p id="<?php echo e($fieldId); ?>-help" class="helper"><?php echo e($hint); ?></p><?php endif; ?>
</div>
