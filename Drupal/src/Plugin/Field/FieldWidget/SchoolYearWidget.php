<?php

declare(strict_types=1);

namespace Drupal\school_term_dates\Plugin\Field\FieldWidget;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\school_term_dates\SchoolYear;
use Drupal\school_term_dates\TermStructure;

/**
 * Form widget for the school years on a School Term Dates page.
 *
 * Shows an "Add new school year" section (also used to edit a year), followed
 * by a table of the school years already entered with Edit and Delete buttons.
 * Changes are kept in the form state and saved with the page.
 */
#[FieldWidget(
  id: 'school_term_dates_year_widget',
  label: new TranslatableMarkup('School years: add, edit and delete'),
  field_types: ['school_term_dates_year'],
  multiple_values: TRUE,
)]
class SchoolYearWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $field_name = $this->fieldDefinition->getName();
    $parents = $form['#parents'];
    $wrapper_id = Html::getId($field_name . '-school-years-wrapper');
    $new_parents = array_merge($parents, [$field_name, 'new']);

    // The years being worked on live in the form state until the page is saved.
    $state = static::getWidgetState($parents, $field_name, $form_state);
    if (!isset($state['years'])) {
      $state['years'] = [];
      foreach ($items as $item) {
        if (!$item->isEmpty()) {
          $state['years'][] = static::cleanValues($item->getValue());
        }
      }
      $state['editing'] = NULL;
      static::setWidgetState($parents, $field_name, $form_state, $state);
    }
    $years = $state['years'];
    $editing = $state['editing'];
    $defaults = ($editing !== NULL && isset($years[$editing])) ? $years[$editing] : [];

    $element['#type'] = 'fieldset';
    $element['#tree'] = TRUE;
    $element['#field_name'] = $field_name;
    $element['#field_parents'] = $parents;
    $element['#school_term_dates_wrapper'] = TRUE;
    $element['#prefix'] = '<div id="' . $wrapper_id . '" class="term-dates-admin">';
    $element['#suffix'] = '</div>';
    $element['#attached']['library'][] = 'school_term_dates/admin';
    $element['#element_validate'][] = [static::class, 'validatePending'];
    $element['#after_build'][] = [static::class, 'afterBuild'];

    // Section 1: add a new school year, or edit an existing one.
    $editing_year = ($editing !== NULL && isset($years[$editing])) ? SchoolYear::fromValues($years[$editing]) : NULL;
    $element['new'] = [
      '#type' => 'details',
      '#open' => TRUE,
      '#title' => $editing === NULL
        ? $this->t('Add new school year')
        : $this->t('Edit school year @label', ['@label' => $editing_year ? $editing_year->label() : '']),
      '#attributes' => ['class' => ['term-dates-admin__new']],
    ];
    $element['new']['help'] = [
      '#markup' => '<p class="description">' . $this->t('All dates are required. The school year runs from the start of Autumn Term A to the end of Summer Term B. The half term is the gap between Term A and Term B, so you do not need to enter it.') . '</p>',
    ];
    $element['new']['columns'] = [
      '#type' => 'container',
      '#parents' => $new_parents,
      '#attributes' => ['class' => ['term-dates-admin__columns']],
    ];
    foreach (TermStructure::TERMS as $term => $term_label) {
      $element['new']['columns'][$term] = [
        '#type' => 'fieldset',
        '#title' => $term_label,
        '#attributes' => ['class' => ['term-dates-admin__card']],
      ];
      foreach (TermStructure::HALVES as $half => $half_label) {
        foreach (['start' => $this->t('First day of @half in the @term term.'), 'end' => $this->t('Last day of @half in the @term term.')] as $edge => $help) {
          $column = $term . '_' . $half . '_' . $edge;
          $element['new']['columns'][$term][$column] = [
            '#type' => 'date',
            '#title' => $edge === 'start'
              ? $this->t('@half start', ['@half' => $half_label])
              : $this->t('@half end', ['@half' => $half_label]),
            '#description' => str_replace(['@half', '@term'], [$half_label, $term_label], (string) $help),
            '#default_value' => $defaults[$column] ?? '',
          ];
        }
      }
    }

    $info = ['field_name' => $field_name, 'parents' => $parents];
    $ajax = [
      'callback' => [static::class, 'ajaxRefresh'],
      'wrapper' => $wrapper_id,
      'effect' => 'fade',
    ];
    $element['new']['actions'] = ['#type' => 'actions'];
    $element['new']['actions']['save'] = [
      '#type' => 'submit',
      '#value' => $editing === NULL ? $this->t('Add school year') : $this->t('Update school year'),
      '#name' => $field_name . '_term_dates_save',
      '#school_term_dates' => $info + ['action' => 'save'],
      '#limit_validation_errors' => [$new_parents],
      '#validate' => [[static::class, 'validateNew']],
      '#submit' => [[static::class, 'submitNew']],
      '#ajax' => $ajax,
    ];
    if ($editing !== NULL) {
      $element['new']['actions']['cancel'] = [
        '#type' => 'submit',
        '#value' => $this->t('Cancel edit'),
        '#name' => $field_name . '_term_dates_cancel',
        '#school_term_dates' => $info + ['action' => 'cancel'],
        '#limit_validation_errors' => [],
        '#submit' => [[static::class, 'submitRow']],
        '#ajax' => $ajax,
      ];
    }

    // Section 2: the school years already entered.
    $element['list_intro'] = [
      '#markup' => '<p class="description">' . $this->t('Changes to school years are saved when you save this page.') . '</p>',
    ];
    $element['list'] = [
      '#type' => 'table',
      '#caption' => $this->t('Existing school years'),
      '#header' => [$this->t('School year'), $this->t('Dates'), $this->t('Actions')],
      '#empty' => $this->t('No school years have been added yet.'),
      '#attributes' => ['class' => ['term-dates-admin__list']],
    ];
    foreach ($years as $i => $values) {
      $year = SchoolYear::fromValues($values);
      $label = $year ? $year->label() : ($values['autumn_a_start'] ?: '?');
      $element['list'][$i]['#attributes']['class'][] = ($editing === $i) ? 'is-editing' : 'is-listed';
      $element['list'][$i]['year'] = ['#plain_text' => $label];
      $element['list'][$i]['dates'] = [
        '#plain_text' => $year
          ? TermStructure::format($year->start()) . ' ' . $this->t('to') . ' ' . TermStructure::format($year->end())
          : (string) $this->t('These dates are not valid. Edit them or delete the school year.'),
      ];
      $element['list'][$i]['actions'] = ['#type' => 'actions'];
      $element['list'][$i]['actions']['edit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Edit'),
        '#name' => $field_name . '_term_dates_edit_' . $i,
        '#attributes' => ['aria-label' => (string) $this->t('Edit school year @label', ['@label' => $label])],
        '#school_term_dates' => $info + ['action' => 'edit', 'delta' => $i],
        '#limit_validation_errors' => [],
        '#submit' => [[static::class, 'submitRow']],
        '#ajax' => $ajax,
      ];
      $element['list'][$i]['actions']['delete'] = [
        '#type' => 'submit',
        '#value' => $this->t('Delete'),
        '#name' => $field_name . '_term_dates_delete_' . $i,
        '#button_type' => 'danger',
        '#attributes' => ['aria-label' => (string) $this->t('Delete school year @label', ['@label' => $label])],
        '#school_term_dates' => $info + ['action' => 'delete', 'delta' => $i],
        '#limit_validation_errors' => [],
        '#submit' => [[static::class, 'submitRow']],
        '#ajax' => $ajax,
      ];
    }

    return $element;
  }

  /**
   * {@inheritdoc}
   *
   * The years come from the form state (built by the add, edit and delete
   * buttons), not from the submitted form values.
   */
  public function extractFormValues(FieldItemListInterface $items, array $form, FormStateInterface $form_state) {
    $field_name = $this->fieldDefinition->getName();
    $state = static::getWidgetState($form['#parents'], $field_name, $form_state);
    if (!isset($state['years'])) {
      return;
    }
    $years = array_values($state['years']);
    usort($years, fn (array $a, array $b) => strcmp($a['autumn_a_start'], $b['autumn_a_start']));
    $items->setValue($years);
    $items->filterEmptyItems();

    // Let flagErrors() map items back to their original deltas.
    $state['original_deltas'] = array_keys($years);
    static::setWidgetState($form['#parents'], $field_name, $form_state, $state);
  }

  /**
   * Keeps only the date columns, as strings.
   */
  protected static function cleanValues(array $values): array {
    $clean = [];
    foreach (TermStructure::dateColumns() as $column) {
      $clean[$column] = (string) ($values[$column] ?? '');
    }
    return $clean;
  }

  /**
   * Flattens the submitted {term: {column: date}} values to {column: date}.
   */
  protected static function flatten(array $values): array {
    $flat = [];
    foreach (array_keys(TermStructure::TERMS) as $term) {
      foreach (TermStructure::columnsFor($term) as $column) {
        $flat[$column] = (string) ($values[$term][$column] ?? '');
      }
    }
    return $flat;
  }

  /**
   * Finds this widget's element in the form from one of its buttons.
   */
  protected static function findWidgetElement(array &$form, array $button): ?array {
    $array_parents = $button['#array_parents'];
    while ($array_parents) {
      array_pop($array_parents);
      $element = NestedArray::getValue($form, $array_parents);
      if (is_array($element) && !empty($element['#school_term_dates_wrapper'])) {
        return $element;
      }
    }
    return NULL;
  }

  /**
   * Clears what was typed in the add/edit section so defaults are used.
   */
  protected static function resetInput(FormStateInterface $form_state, array $new_parents): void {
    $input = $form_state->getUserInput();
    NestedArray::unsetValue($input, $new_parents);
    $form_state->setUserInput($input);
  }

  /**
   * Validates the add/edit section when Add or Update is selected.
   */
  public static function validateNew(array &$form, FormStateInterface $form_state): void {
    $button = $form_state->getTriggeringElement();
    $info = $button['#school_term_dates'];
    $state = static::getWidgetState($info['parents'], $info['field_name'], $form_state);
    $new_parents = array_merge($info['parents'], [$info['field_name'], 'new']);
    $values = static::flatten($form_state->getValue($new_parents) ?: []);

    $others = [];
    foreach ($state['years'] as $i => $existing) {
      if ($i === $state['editing']) {
        continue;
      }
      if ($year = SchoolYear::fromValues($existing)) {
        $others[] = $year;
      }
    }
    $errors = TermStructure::validate($values, $others);
    if (!$errors) {
      return;
    }

    $widget = static::findWidgetElement($form, $button);
    foreach ($errors as $column => $error) {
      $term = strstr($column, '_', TRUE);
      $target = $widget['new']['columns'][$term][$column] ?? $widget;
      $form_state->setError($target, static::errorMessage($error));
    }
  }

  /**
   * Turns a validation error code into a message.
   */
  protected static function errorMessage(array $error): TranslatableMarkup {
    return match ($error['code']) {
      'required' => new TranslatableMarkup('This field is required.'),
      'invalid' => new TranslatableMarkup('Enter a valid date.'),
      'a_end_before_start' => new TranslatableMarkup('Must not be before Term A start.'),
      'b_not_after_a' => new TranslatableMarkup('Term B must start after Term A ends.'),
      'b_end_before_start' => new TranslatableMarkup('Must not be before Term B start.'),
      'not_after_previous' => new TranslatableMarkup('Must be after the end of the previous term.'),
      'overlap' => new TranslatableMarkup('These dates overlap the existing school year @label.', ['@label' => $error['label'] ?? '']),
      default => new TranslatableMarkup('Check this date.'),
    };
  }

  /**
   * Adds or updates a school year in the form state.
   */
  public static function submitNew(array &$form, FormStateInterface $form_state): void {
    $button = $form_state->getTriggeringElement();
    $info = $button['#school_term_dates'];
    $parents = $info['parents'];
    $field_name = $info['field_name'];
    $new_parents = array_merge($parents, [$field_name, 'new']);

    $state = static::getWidgetState($parents, $field_name, $form_state);
    $year = static::flatten($form_state->getValue($new_parents) ?: []);
    if ($state['editing'] !== NULL && isset($state['years'][$state['editing']])) {
      $state['years'][$state['editing']] = $year;
    }
    else {
      $state['years'][] = $year;
    }
    usort($state['years'], fn (array $a, array $b) => strcmp($a['autumn_a_start'], $b['autumn_a_start']));
    $state['years'] = array_values($state['years']);
    $state['editing'] = NULL;
    static::setWidgetState($parents, $field_name, $form_state, $state);

    static::resetInput($form_state, $new_parents);
    $form_state->setRebuild();
  }

  /**
   * Handles Edit, Delete and Cancel edit.
   */
  public static function submitRow(array &$form, FormStateInterface $form_state): void {
    $button = $form_state->getTriggeringElement();
    $info = $button['#school_term_dates'];
    $parents = $info['parents'];
    $field_name = $info['field_name'];
    $new_parents = array_merge($parents, [$field_name, 'new']);

    $state = static::getWidgetState($parents, $field_name, $form_state);
    $delta = $info['delta'] ?? NULL;
    switch ($info['action']) {
      case 'edit':
        $state['editing'] = $delta;
        break;

      case 'delete':
        unset($state['years'][$delta]);
        $state['years'] = array_values($state['years']);
        if ($state['editing'] === $delta) {
          $state['editing'] = NULL;
        }
        elseif ($state['editing'] !== NULL && $state['editing'] > $delta) {
          $state['editing']--;
        }
        break;

      case 'cancel':
        $state['editing'] = NULL;
        break;
    }
    static::setWidgetState($parents, $field_name, $form_state, $state);

    static::resetInput($form_state, $new_parents);
    $form_state->setRebuild();
  }

  /**
   * Ajax callback: returns the refreshed widget.
   */
  public static function ajaxRefresh(array &$form, FormStateInterface $form_state) {
    return static::findWidgetElement($form, $form_state->getTriggeringElement());
  }

  /**
   * Stops dates that were typed but not added from being lost on Save.
   */
  public static function validatePending(array &$element, FormStateInterface $form_state, array &$complete_form): void {
    $trigger = $form_state->getTriggeringElement();
    if (!empty($trigger['#school_term_dates'])) {
      return;
    }
    $field_name = $element['#field_name'];
    $state = static::getWidgetState($element['#field_parents'], $field_name, $form_state);
    $editing = $state['editing'] ?? NULL;
    $defaults = ($editing !== NULL && isset($state['years'][$editing])) ? $state['years'][$editing] : [];
    $new_parents = array_merge($element['#field_parents'], [$field_name, 'new']);
    $submitted = static::flatten($form_state->getValue($new_parents) ?: []);
    foreach ($submitted as $column => $value) {
      if ($value !== (string) ($defaults[$column] ?? '')) {
        $form_state->setError($element['new'], new TranslatableMarkup('You have entered school year dates that have not been added. Select "Add school year" (or "Update school year") before saving this page, or clear the dates.'));
        return;
      }
    }
  }

}
