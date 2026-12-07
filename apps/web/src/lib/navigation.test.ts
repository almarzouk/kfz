import { describe, expect, it } from "vitest";
import {
  canAccessRoute,
  filterNavigationSections,
  flattenNavigationItems,
  getHomeHref,
} from "./navigation";
import {
  rolePermissionFixtures,
  type DefaultRoleName,
} from "./role-permissions";

function navSnapshotForRole(role: DefaultRoleName) {
  const sections = filterNavigationSections([...rolePermissionFixtures[role]]);

  return sections.map((section) => ({
    section: section.labelKey,
    items: section.items.map((item) => item.href),
  }));
}

describe("navigation permissions", () => {
  it("owner sees all nav items", () => {
    const visible = flattenNavigationItems(
      filterNavigationSections([...rolePermissionFixtures.owner]),
    );

    expect(visible.map((item) => item.href)).toEqual(
      flattenNavigationItems().map((item) => item.href),
    );

    expect(navSnapshotForRole("owner")).toMatchSnapshot();
  });

  it("mechanic sees only permitted nav", () => {
    expect(navSnapshotForRole("mechanic")).toMatchSnapshot();
  });

  it("manager sees operational nav without settings", () => {
    expect(navSnapshotForRole("manager")).toMatchSnapshot();
  });

  it("office sees billing and customer nav without team settings", () => {
    expect(navSnapshotForRole("office")).toMatchSnapshot();
  });

  it("mechanic cannot access dashboard directly", () => {
    expect(
      canAccessRoute("/dashboard", [...rolePermissionFixtures.mechanic]),
    ).toBe(false);
  });

  it("mechanic can access work orders", () => {
    expect(
      canAccessRoute("/auftraege", [...rolePermissionFixtures.mechanic]),
    ).toBe(true);
  });

  it("mechanic can access intake wizard", () => {
    expect(
      canAccessRoute("/annahme", [...rolePermissionFixtures.mechanic]),
    ).toBe(true);
  });

  it("mechanic cannot access invoices", () => {
    expect(
      canAccessRoute("/rechnungen", [...rolePermissionFixtures.mechanic]),
    ).toBe(false);
  });

  it("mechanic home is work orders not dashboard", () => {
    expect(getHomeHref([...rolePermissionFixtures.mechanic])).toBe("/auftraege");
    expect(getHomeHref([...rolePermissionFixtures.owner])).toBe("/dashboard");
    expect(getHomeHref([...rolePermissionFixtures.office])).toBe("/dashboard");
  });
});
