import { Row, Label, Input, Actions, Button } from './ui.jsx';

export default function Step2({ formData, setFormData, onNext }) {
  return (
    <>
      <Row>
        <Label>Fecha</Label>
        <Input
          type="date"
          value={formData.fecha}
          onChange={(e) => setFormData(f => ({ ...f, fecha: e.target.value }))}
        />
      </Row>
      <Row>
        <Label>Personas</Label>
        <Input
          type="number"
          min={1}
          value={formData.personas}
          onChange={(e) => setFormData(f => ({ ...f, personas: Number(e.target.value || 1) }))}
        />
      </Row>

      <Actions>
        <Button variant="secondary" onClick={onNext}>Next</Button>
      </Actions>
    </>
  );
}
