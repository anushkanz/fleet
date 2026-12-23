import { render, screen } from '@testing-library/react';
import { expect, it } from 'vitest';
import { Button, Field, FileUpload, Notice } from './index';

it('ties the label, hint and error to the input', () => {
  render(<Field label="Email" hint="Work address" error="Enter an email address" />);
  const input = screen.getByLabelText('Email');
  expect(input).toHaveAccessibleDescription('Work address Enter an email address');
  expect(input).toBeInvalid();
});

it('cannot be pressed twice while busy, and does not submit by accident', () => {
  render(<Button busy>Save</Button>);
  expect(screen.getByRole('button', { name: 'Save' })).toBeDisabled();
  expect(screen.getByRole('button')).toHaveAttribute('type', 'button');
});

it('asks for a PDF, JPG, PNG or HEIC file', () => {
  render(<FileUpload label="Invoice" hint="PDF, JPG, PNG or HEIC, up to 20 MB." />);
  const input = screen.getByLabelText('Invoice');
  expect(input).toHaveAttribute('type', 'file');
  expect(input).toHaveAttribute('accept', expect.stringContaining('.pdf'));
  expect(input).toHaveAccessibleDescription('PDF, JPG, PNG or HEIC, up to 20 MB.');
});

it('interrupts only for problems', () => {
  render(
    <>
      <Notice look="danger">Not saved</Notice>
      <Notice look="success">Saved</Notice>
    </>,
  );
  expect(screen.getByRole('alert')).toHaveTextContent('Not saved');
  expect(screen.getByRole('status')).toHaveTextContent('Saved');
});
