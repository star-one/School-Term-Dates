/**
 * @file
 * "Add to calendar" behaviour.
 *
 * The link's own href is a webcal:// address, which opens the visitor's
 * calendar app and offers to add the events. On phones and tablets that can
 * share files, the calendar file is shared instead, which offers the calendar
 * app straight away. If anything fails, the file is saved to the device.
 */
((Drupal, once) => {
  Drupal.behaviors.schoolTermDatesCalendar = {
    attach(context) {
      once('school-term-dates-add', '.js-term-dates-add', context).forEach((link) => {
        link.addEventListener('click', (event) => {
          const canShare = window.fetch && window.File && navigator.share && navigator.canShare
            && window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
          if (!canShare) {
            // Leave the webcal:// link to do its work.
            return;
          }
          event.preventDefault();
          fetch(link.dataset.icsUrl, { credentials: 'same-origin' })
            .then((response) => {
              if (!response.ok) {
                throw new Error('Calendar file not available');
              }
              return response.blob();
            })
            .then((blob) => {
              const file = new File([blob], link.dataset.filename, { type: 'text/calendar' });
              if (!navigator.canShare({ files: [file] })) {
                throw new Error('Sharing files is not supported');
              }
              return navigator.share({ files: [file], title: link.dataset.title });
            })
            .catch((error) => {
              if (error && error.name === 'AbortError') {
                // The visitor closed the share sheet.
                return;
              }
              // Fall back to saving the file to the device.
              window.location.href = link.dataset.downloadUrl;
            });
        });
      });
    },
  };
})(Drupal, once);
