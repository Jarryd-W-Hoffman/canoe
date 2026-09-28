import { render, screen } from "@testing-library/react";
import type { AnchorHTMLAttributes } from "react";
import { describe, expect, it, vi } from "vitest";

import * as fixtures from "./fixtures";
import type { Paginator } from "../../resources/js/types/portal";

// Component tests care about what is rendered and which visits are asked
// for, not about Inertia itself. The smoke test uses the real thing.
vi.mock("@inertiajs/react", () => ({
  Link: ({ children, href, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
    <a href={href} {...props}>
      {children}
    </a>
  ),
  router: { reload: vi.fn(), visit: vi.fn(), get: vi.fn() },
  usePage: () => ({ props: { brand: {}, appName: "Acme", flash: {} } }),
}));

import Pagination from "../../resources/js/Components/Pagination";

/**
 * The page window used to be rendered by a Blade component. It now lives
 * here, so this is where the ellipses and adjacent-page rules are pinned.
 */
const paginator = (overrides: Partial<Paginator<unknown>> = {}) =>
  fixtures.paginator<unknown>({ last_page: 6, total: 30, from: 1, to: 5, ...overrides });

const pageLinks = () =>
  screen
    .getAllByRole("link")
    .map((link) => link.textContent)
    .filter((text) => /^\d+$/.test(text));

describe("Pagination", () => {
  it("renders nothing when there is only one page", () => {
    const { container } = render(
      <Pagination paginator={paginator({ last_page: 1 })} />
    );

    expect(container).toBeEmptyDOMElement();
  });

  it("reports which results are on show", () => {
    render(<Pagination paginator={paginator({ from: 6, to: 10, current_page: 2 })} />);

    expect(screen.getByText(/Showing/)).toHaveTextContent(
      "Showing 6 to 10 of 30 results"
    );
  });

  it("marks the current page and does not link it", () => {
    render(<Pagination paginator={paginator({ current_page: 3 })} />);

    expect(screen.getByText("3")).toHaveAttribute("aria-current", "page");
    expect(pageLinks()).not.toContain("3");
  });

  it("links the pages adjacent to the current one", () => {
    render(<Pagination paginator={paginator({ current_page: 3 })} />);

    expect(pageLinks()).toEqual(expect.arrayContaining(["2", "4"]));
  });

  it("always links the first and last page", () => {
    render(<Pagination paginator={paginator({ current_page: 3 })} />);

    expect(pageLinks()).toEqual(expect.arrayContaining(["1", "6"]));
  });

  it("shows an ellipsis on each side when the window is detached from both ends", () => {
    render(<Pagination paginator={paginator({ current_page: 5, last_page: 10 })} />);

    expect(screen.getAllByText("…")).toHaveLength(2);
  });

  it("drops the leading ellipsis when the window reaches back to the first page", () => {
    // Pages 2, 3 and 4 are shown, so page 1 sits directly beside the window.
    render(<Pagination paginator={paginator({ current_page: 3 })} />);

    expect(screen.getAllByText("…")).toHaveLength(1);
  });

  it("drops the trailing ellipsis when the window reaches the last page", () => {
    render(<Pagination paginator={paginator({ current_page: 5, last_page: 6 })} />);

    expect(screen.getAllByText("…")).toHaveLength(1);
  });

  it("disables the previous control on the first page", () => {
    render(<Pagination paginator={paginator({ current_page: 1 })} />);

    expect(screen.queryByLabelText("Previous page")).not.toBeInTheDocument();
    expect(screen.getByLabelText("Next page")).toBeInTheDocument();
  });

  it("disables the next control on the last page", () => {
    render(<Pagination paginator={paginator({ current_page: 6, from: 26, to: 30 })} />);

    expect(screen.queryByLabelText("Next page")).not.toBeInTheDocument();
    expect(screen.getByLabelText("Previous page")).toBeInTheDocument();
  });
});
