// src/components/CheckoutStepper.jsx
import React from 'react';
import './CheckoutStepper.css'; // ← estilos puros

/* === Checkout Stepper (inline -> CSS puro) === */
function CheckoutStepper({
  current = 1,
  labels = [
    'Select Date and Travelers',
    'Traveler Details',
    'Payment Details'
  ],
  onJumpTo,
}) {
  const phases = [1, 2, 3];

  function CheckIcon() {
    return (
      <svg
        xmlns="http://www.w3.org/2000/svg"
        width="18"
        height="18"
        viewBox="0 0 24 24"
        fill="none"
        aria-hidden="true"
        className="check-icon"
      >
        <path
          d="M5.5 12.5l4 4 9-9"
          stroke="#fff"
          strokeWidth="3"
          strokeLinecap="round"
          strokeLinejoin="round"
        />
      </svg>
    );
  }

  return (
    <div className="checkout-stepper-wrap">
      <nav aria-label="Progress">
        <ul className="stepper checkout-stepper">
          <div className="track" />
          {phases.map((n, i) => {
            const isActive = current === n;
            const isCompleted = n < current;
            const isPending = n > current;

            const liClass = [
              'phase',
              isActive ? 'active' : '',
              (isPending || isCompleted) ? 'pending is-disabled' : '',
              isCompleted ? 'completed' : ''
            ].filter(Boolean).join(' ');

            return (
              <li key={n} className={liClass}>
                <div
                  className="info"
                  aria-current={isActive ? 'step' : undefined}
                  aria-disabled={!(isActive || isCompleted) ? true : undefined}
                >
                  <div className="circle">
                    {isCompleted ? <CheckIcon /> : n}
                  </div>

                  <span
                    className="phase-label"
                    role={isCompleted ? 'button' : undefined}
                    tabIndex={isCompleted ? 0 : -1}
                    onClick={isCompleted ? () => onJumpTo?.(n) : undefined}
                    onKeyDown={isCompleted ? (e) => {
                      if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        onJumpTo?.(n);
                      }
                    } : undefined}
                  >
                    {labels[i] || `Step ${n}`}
                  </span>
                </div>
              </li>
            );
          })}
        </ul>
      </nav>
    </div>
  );
}
/* === /Checkout Stepper === */

export default CheckoutStepper;
