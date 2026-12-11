<?php

declare(strict_types=1);

namespace Drupal\school_term_dates\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\school_term_dates\StyleBuilder;

/**
 * Settings for how School Term Dates pages look.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'school_term_dates_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['school_term_dates.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('school_term_dates.settings');

    $form['infobox'] = [
      '#type' => 'details',
      '#title' => $this->t('Next-event infobox'),
      '#open' => TRUE,
      '#description' => $this->t('The box above the term cards. It shows the date of the next school holiday (during term time) or the next period of school (during a holiday), with a countdown.'),
    ];
    $form['infobox']['infobox_term_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Wording during term time'),
      '#description' => $this->t('The date is added after this text.'),
      '#default_value' => $config->get('infobox_term_text'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];
    $form['infobox']['infobox_holiday_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Wording during a holiday'),
      '#description' => $this->t('The date is added after this text.'),
      '#default_value' => $config->get('infobox_holiday_text'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];
    $form['infobox']['next_background'] = [
      '#type' => 'color',
      '#title' => $this->t('Background colour'),
      '#default_value' => $config->get('next_background'),
    ];
    $form['infobox']['next_text'] = [
      '#type' => 'color',
      '#title' => $this->t('Text colour'),
      '#default_value' => $config->get('next_text'),
    ];

    $form['cards'] = [
      '#type' => 'details',
      '#title' => $this->t('Term cards'),
      '#open' => TRUE,
      '#description' => $this->t('The heading colour of each term card. The heading text turns white or dark automatically so it stays readable.'),
    ];
    $form['cards']['autumn_colour'] = [
      '#type' => 'color',
      '#title' => $this->t('Autumn'),
      '#default_value' => $config->get('autumn_colour'),
    ];
    $form['cards']['spring_colour'] = [
      '#type' => 'color',
      '#title' => $this->t('Spring'),
      '#default_value' => $config->get('spring_colour'),
    ];
    $form['cards']['summer_colour'] = [
      '#type' => 'color',
      '#title' => $this->t('Summer'),
      '#default_value' => $config->get('summer_colour'),
    ];
    $form['cards']['card_background'] = [
      '#type' => 'color',
      '#title' => $this->t('Card background'),
      '#default_value' => $config->get('card_background'),
    ];

    $form['custom'] = [
      '#type' => 'details',
      '#title' => $this->t('Custom styles'),
      '#open' => !empty($config->get('custom_css')),
    ];
    $form['custom']['custom_css'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Custom CSS'),
      '#rows' => 14,
      '#default_value' => $config->get('custom_css'),
      '#description' => $this->t('Added after the default styles on every School Term Dates page, so these rules override them. Useful selectors: <code>.term-dates</code>, <code>.term-dates__next</code>, <code>.term-dates__next-title</code>, <code>.term-dates__countdown</code>, <code>.term-dates__year-title</code>, <code>.term-dates__columns</code>, <code>.term-dates__card</code> (also <code>--autumn</code>, <code>--spring</code>, <code>--summer</code>), <code>.term-dates__term</code>, <code>.term-dates__period</code>, <code>.term-dates__period--break</code>, <code>.term-dates__label</code>, <code>.term-dates__range</code> and <code>.term-dates__twister</code>. Custom properties you can set on <code>.term-dates</code>: <code>--td-next-bg</code>, <code>--td-next-fg</code>, <code>--td-next-size</code>, <code>--td-radius</code>, <code>--td-gap</code>, <code>--td-card-bg</code>, <code>--td-border</code>, <code>--td-muted</code>.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    foreach (array_keys(StyleBuilder::COLOURS) as $key) {
      if (!StyleBuilder::isHex($form_state->getValue($key))) {
        $form_state->setErrorByName($key, $this->t('Enter a colour such as #0f7a52.'));
      }
    }
    if (str_contains((string) $form_state->getValue('custom_css'), '<')) {
      $form_state->setErrorByName('custom_css', $this->t('Custom CSS must not contain the "<" character.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config('school_term_dates.settings');
    foreach (['infobox_term_text', 'infobox_holiday_text', 'custom_css'] as $key) {
      $config->set($key, trim((string) $form_state->getValue($key)));
    }
    foreach (array_keys(StyleBuilder::COLOURS) as $key) {
      $config->set($key, strtolower((string) $form_state->getValue($key)));
    }
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
