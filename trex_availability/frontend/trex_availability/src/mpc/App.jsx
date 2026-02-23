import React from 'react';
import Calendar from './Calendar.jsx';

export default function App(props) {
  // props.dataset: data-* del #mpc-calendar (api, keys, year, month, etc.)
  // props.drupalSettings: drupalSettings.trexAvailability / machupicchuAvailability si existen
  return (
    <Calendar {...props} />
  );
}
